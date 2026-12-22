<?php

declare(strict_types=1);

namespace Lares\Core\Components;

use Lares\Core\Infrastructure\Security\DeviceCookie;
use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Notification\Sender;
use Lares\Core\Repository\Devices;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * One line that says this device could take notifications, with the way to the settings where it is asked.
 * For a screen whose reminders would otherwise go nowhere. Whoever has seen enough of it puts it away,
 * which the browser remembers (`hint_controller.ts`).
 */
#[AsTwigComponent]
final readonly class NotificationsHint
{
    public function __construct(
        private Sender $sender,
        private Devices $devices,
        private Security $security,
        private RequestStack $requests,
    ) {}

    // Only where there is something to gain: Lares can send them, and this device of this person takes none yet.
    public function isOffered(): bool
    {
        $request = $this->requests->getMainRequest();
        $user = $this->security->getUser();
        if ($this->sender->key() === null || $request === null || !$user instanceof SignedIn) {
            return false;
        }

        $here = DeviceCookie::read($request)[0] ?? null;
        $device = $here === null ? null : $this->devices->find($here);

        return $device !== null && $device->person()->equals($user->person()) && $device->subscription() === null;
    }
}
