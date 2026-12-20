<?php

declare(strict_types=1);

namespace Lares\Core\Command\RememberDevice;

use Lares\Core\Command\CommandHandler;
use Lares\Core\Model\Device;
use Lares\Core\Repository\Devices;
use Psl\DateTime\Timestamp;

final readonly class RememberDeviceHandler implements CommandHandler
{
    public function __construct(
        private Devices $devices,
    ) {}

    public function __invoke(RememberDevice $command): void
    {
        $this->devices->add(
            new Device($command->device, $command->person, $command->name, $command->token->hash(), Timestamp::now()),
        );
    }
}
