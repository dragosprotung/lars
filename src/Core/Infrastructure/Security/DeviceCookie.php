<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Security;

use Lares\Core\Model\Device;
use Psl\DateTime\Duration;
use Psl\DateTime\Timestamp;
use Psl\Iter;
use Psl\Str;
use Psl\Type;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Throwable;

/**
 * The cookie a remembered device carries: its id and its token, joined by a dot.
 * Whoever decides about it during a request leaves the decision on the request, and the response takes it along at the end.
 */
final readonly class DeviceCookie
{
    public const string NAME = 'lares_device';

    // The cookie lives as long as an unused device does; a used one gets a new cookie with each new token.
    private const int DAYS = 90;

    private const string DECIDED = '_lares_device_cookie';

    /**
     * @return null|array{Device\Id, Device\Token} Null when there is none or it is not one of ours.
     */
    public static function read(Request $request): ?array
    {
        $parts = Str\split($request->cookies->getString(self::NAME), delimiter: '.');

        if (Iter\count($parts) !== 2 || $parts[1] === '') {
            return null;
        }

        try {
            return [Device\Id::fromString($parts[0]), Device\Token::shown($parts[1])];
        } catch (Throwable) {
            return null;
        }
    }

    public static function give(
        Request $request,
        Device\Id $device,
        #[\SensitiveParameter]
        Device\Token $token,
        Timestamp $now,
    ): void {
        $request->attributes->set(
            self::DECIDED,
            Cookie::create(self::NAME)
                ->withValue($device->asString() . '.' . $token->secret)
                ->withExpires($now->plus(Duration::hours(24 * self::DAYS))->getSeconds())
                ->withPath('/')
                // Sent back only to this host, only over HTTPS where the app is reached that way, never to a script,
                // and not along with a request that another site starts, other than a plain link here.
                ->withSecure($request->isSecure())
                ->withHttpOnly(true)
                ->withSameSite(Cookie::SAMESITE_LAX),
        );
    }

    public static function takeAway(Request $request): void
    {
        $request->attributes->set(self::DECIDED, false);
    }

    #[AsEventListener]
    public function onResponse(ResponseEvent $event): void
    {
        $decided = Type\nullable(Type\union(Type\instance_of(Cookie::class), Type\literal_scalar(false)))
            ->coerce($event->getRequest()->attributes->get(self::DECIDED));

        if ($decided instanceof Cookie) {
            $event->getResponse()->headers->setCookie($decided);
        }

        if ($decided === false) {
            $event->getResponse()->headers->clearCookie(self::NAME, '/');
        }
    }
}
