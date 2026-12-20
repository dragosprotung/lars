<?php

declare(strict_types=1);

namespace Lares\Core\Command\RenewDevice;

use Lares\Core\Clock;
use Lares\Core\Command\CommandHandler;
use Lares\Core\Repository\Devices;

final readonly class RenewDeviceHandler implements CommandHandler
{
    public function __construct(
        private Devices $devices,
        private Clock $clock,
    ) {}

    public function __invoke(RenewDevice $command): void
    {
        $this->devices->find($command->device)?->renew($command->token, $this->clock->now());
    }
}
