<?php

declare(strict_types=1);

namespace Lares\Core\Command\StopNotifications;

use Lares\Core\Command\CommandHandler;
use Lares\Core\Repository\Devices;

final readonly class StopNotificationsHandler implements CommandHandler
{
    public function __construct(
        private Devices $devices,
    ) {}

    public function __invoke(StopNotifications $command): void
    {
        $device = $this->devices->find($command->device);
        if ($device === null || !$device->person()->equals($command->person)) {
            return;
        }

        $device->stopNotifications();
    }
}
