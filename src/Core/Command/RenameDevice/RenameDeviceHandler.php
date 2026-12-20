<?php

declare(strict_types=1);

namespace Lares\Core\Command\RenameDevice;

use Lares\Core\Command\CommandHandler;
use Lares\Core\Repository\Devices;

final readonly class RenameDeviceHandler implements CommandHandler
{
    public function __construct(
        private Devices $devices,
    ) {}

    public function __invoke(RenameDevice $command): void
    {
        $device = $this->devices->find($command->device);

        // Someone else's device is none of theirs to name: nothing happens, and nothing is said about it.
        if ($device === null || !$device->person()->equals($command->person)) {
            return;
        }

        $device->rename($command->name);
    }
}
