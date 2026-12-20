<?php

declare(strict_types=1);

namespace Lares\Core\Command\RememberDevice;

use Lares\Core\Clock;
use Lares\Core\Command\CommandHandler;
use Lares\Core\Model\Device;
use Lares\Core\Repository\Devices;

final readonly class RememberDeviceHandler implements CommandHandler
{
    public function __construct(
        private Devices $devices,
        private Clock $clock,
    ) {}

    public function __invoke(RememberDevice $command): void
    {
        $this->devices->add(
            new Device(
                $command->device,
                $command->person,
                $command->name,
                $command->token->hash(),
                $this->clock->now(),
            ),
        );
    }
}
