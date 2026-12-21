<?php

declare(strict_types=1);

namespace Lares\Core\Notification;

use Lares\Core\Clock;
use Lares\Core\Command\CommandBus;
use Lares\Core\Command\StopNotifications\StopNotifications;
use Lares\Core\Model\Device;
use Lares\Core\Model\Person;
use Lares\Core\Repository\Devices;

/**
 * Says something to a device, or to all of a person's, and keeps the list of devices true:
 * one whose browser the push service no longer knows takes no notifications from then on.
 */
final readonly class Notifier
{
    public function __construct(
        private Sender $sender,
        private CommandBus $commands,
        private Devices $devices,
        private Clock $clock,
    ) {}

    /**
     * To every device of a person that takes notifications.
     *
     * @return int<0, max> To how many it went.
     */
    public function toPerson(Person\Id $person, Notice $notice): int
    {
        $now = $this->clock->now();
        $sent = 0;
        foreach ($this->devices->of($person) as $device) {
            if (!(!$device->isOver($now) && $this->toDevice($device, $notice) === Outcome::Sent)) {
                continue;
            }

            ++$sent;
        }

        return $sent;
    }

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
