<?php

declare(strict_types=1);

namespace Lares\Core\Command\AllowNotifications;

use Lares\Core\Command\CommandHandler;
use Lares\Core\Repository\Devices;

final readonly class AllowNotificationsHandler implements CommandHandler
{
    public function __construct(
        private Devices $devices,
    ) {}

    public function __invoke(AllowNotifications $command): void
    {
        $device = $this->devices->find($command->device);
        // Someone else's device is none of theirs to change: nothing happens, and nothing is said about it.
        if ($device === null || !$device->person()->equals($command->person)) {
            return;
        }

        $device->takeNotifications($command->subscription);
    }
}
