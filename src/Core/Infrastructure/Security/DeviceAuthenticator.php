<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Security;

use Lares\Core\Clock;
use Lares\Core\Command\CommandBus;
use Lares\Core\Command\EndDevice\EndDevice;
use Lares\Core\Command\RenewDevice\RenewDevice;
use Lares\Core\Model\Device;
use Lares\Core\Model\Device\Shown;
use Lares\Core\Projection\People;
use Lares\Core\Repository\Devices;
use Override;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

/**
 * Signs a remembered device in from its token, when the browser has no session.
 * The rules: only a hash of the token is kept; the token is replaced each time it is used;
 * a token that is neither the current one nor the one just replaced was copied, and ends the device;
 * a device ends when it was unused for too long or is too old; and its person must still be one of the house.
 */
final class DeviceAuthenticator extends AbstractAuthenticator
{
    public function __construct(
        private readonly Devices $devices,
        private readonly People $people,
        private readonly CommandBus $commands,
        private readonly TokenStorageInterface $tokens,
        private readonly Clock $clock,
    ) {}

    /**
     * True and never null, although the firewall is lazy: a lazy sign-in may happen after the response has left,
     * and then the device has its new token in the database while the browser still holds the old one.
     * The next visit would look like a copied token and end the device.
     */
    #[Override]
    public function supports(Request $request): bool
    {
        if (DeviceCookie::read($request) === null) {
            return false;
        }

        // Someone the session already knows is not asked again.
        return $this->tokens->getToken() === null;
    }

    #[Override]
    public function authenticate(Request $request): Passport
    {
        [$id, $token] = DeviceCookie::read($request) ?? throw new AuthenticationException('No device.');
        $device = $this->devices->find($id) ?? throw new AuthenticationException('The device is not remembered.');
        $now = $this->clock->now();

        if ($device->isOver($now)) {
            $this->commands->dispatch(new EndDevice($id));

            throw new AuthenticationException('The device has run out.');
        }

        $shown = $device->shown($token, $now);

        if ($shown === Shown::Copied) {
            $this->commands->dispatch(new EndDevice($id));

            throw new CustomUserMessageAuthenticationException('The token was used before: someone has a copy.');
        }

        $person = $this->people->find($device->person());

        $account = $person?->account();

        if ($person === null || $account === null) {
            $this->commands->dispatch(new EndDevice($id));

            throw new AuthenticationException('The person is no longer one of the house.');
        }

        if ($shown === Shown::Current) {
            $next = Device\Token::generate();
            $this->commands->dispatch(new RenewDevice($id, $next));
            DeviceCookie::give($request, $id, $next, $now);
        }

        return new SelfValidatingPassport(new UserBadge($account, static fn(): SignedIn => SignedIn::as(
            $person,
            $account,
        )));
    }

    #[Override]
    public function onAuthenticationSuccess(
        Request $request,
        #[\SensitiveParameter]
        TokenInterface $token,
        string $firewallName,
    ): ?Response {
        return null;
    }

    // The request goes on as anyone's, and the browser loses a cookie that is good for nothing.
    #[Override]
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        DeviceCookie::takeAway($request);

        return null;
    }
}
