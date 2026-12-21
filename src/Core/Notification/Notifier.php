<?php

declare(strict_types=1);

namespace Lares\Core\Notification;

use Lares\Core\Command\CommandBus;
use Lares\Core\Command\StopNotifications\StopNotifications;
use Lares\Core\Model\Device;

/**
 * Says something to a device, and keeps the list of devices true:
 * one whose browser the push service no longer knows takes no notifications from then on.
 */
final readonly class Notifier
{
    public function __construct(
        private Sender $sender,
        private CommandBus $commands,
    ) {}

    // Null when the device takes no notifications.
    public function toDevice(Device $device, Notice $notice): ?Outcome
    {
        $subscription = $device->subscription();
        if ($subscription === null) {
            return null;
        }

        $outcome = $this->sender->send($subscription, $notice);
        if ($outcome === Outcome::Gone) {
            $this->commands->dispatch(new StopNotifications($device->person(), $device->id()));
        }

        return $outcome;
    }
}
