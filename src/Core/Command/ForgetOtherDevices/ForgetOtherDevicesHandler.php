<?php

declare(strict_types=1);

namespace Lares\Core\Command\ForgetOtherDevices;

use Lares\Core\Command\CommandHandler;
use Lares\Core\Repository\Devices;

final readonly class ForgetOtherDevicesHandler implements CommandHandler
{
    public function __construct(
        private Devices $devices,
    ) {}

    public function __invoke(ForgetOtherDevices $command): void
    {
        foreach ($this->devices->of($command->person) as $device) {
            if ($command->keep !== null && $device->id()->equals($command->keep)) {
                continue;
            }

            $this->devices->remove($device);
        }
    }
}
