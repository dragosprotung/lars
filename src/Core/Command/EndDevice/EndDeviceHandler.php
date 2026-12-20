<?php

declare(strict_types=1);

namespace Lares\Core\Command\EndDevice;

use Lares\Core\Command\CommandHandler;
use Lares\Core\Repository\Devices;

final readonly class EndDeviceHandler implements CommandHandler
{
    public function __construct(
        private Devices $devices,
    ) {}

    public function __invoke(EndDevice $command): void
    {
        $device = $this->devices->find($command->device);

        if ($device === null) {
            return;
        }

        $this->devices->remove($device);
    }
}
