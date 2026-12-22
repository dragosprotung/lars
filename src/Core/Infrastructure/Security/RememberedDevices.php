<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Security;

use Lares\Core\Clock;
use Lares\Core\Command\CommandBus;
use Lares\Core\Command\EndDevice\EndDevice;
use Lares\Core\Command\RememberDevice\RememberDevice;
use Lares\Core\Model\Device;
use Lares\Core\Projection\People;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Authenticator\OidcLoginAuthenticator;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\Security\Http\Event\LogoutEvent;

// A browser is remembered from the moment its person signs in at the provider, until they sign out.
final readonly class RememberedDevices
{
    public function __construct(
        private People $people,
        private CommandBus $commands,
        private Clock $clock,
    ) {}

    #[AsEventListener]
    public function onSignIn(LoginSuccessEvent $event): void
    {
        // Only a sign-in at the provider makes a device; one from a device's own token renews it.
        if (!$event->getAuthenticator() instanceof OidcLoginAuthenticator) {
            return;
        }

        $request = $event->getRequest();
        $person = $this->people->withAccount($event->getUser()->getUserIdentifier());

        if ($person === null) {
            return;
        }

        // Signing in again on the same browser replaces what it had.
        $had = DeviceCookie::read($request);
        if ($had !== null) {
            $this->commands->dispatch(new EndDevice($had[0]));
        }

        $id = Device\Id::generate();
        $token = Device\Token::generate();

        $this->commands->dispatch(
            new RememberDevice(
                $id,
                $person->id(),
                Device\Name::fromUserAgent($request->headers->get('User-Agent') ?? ''),
                $token,
            ),
        );
        DeviceCookie::give($request, $id, $token, $this->clock->now());
    }

    #[AsEventListener]
    public function onSignOut(LogoutEvent $event): void
    {
        $had = DeviceCookie::read($event->getRequest());

        if ($had === null) {
            return;
        }

        $this->commands->dispatch(new EndDevice($had[0]));
        DeviceCookie::takeAway($event->getRequest());
    }
}
