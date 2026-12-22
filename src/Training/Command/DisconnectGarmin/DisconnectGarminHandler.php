<?php

declare(strict_types=1);

namespace Lares\Training\Command\DisconnectGarmin;

use Lares\Core\Command\CommandHandler;
use Lares\Training\Repository\Garmin\Connections;

final readonly class DisconnectGarminHandler implements CommandHandler
{
    public function __construct(
        private Connections $connections,
    ) {}

    public function __invoke(DisconnectGarmin $command): void
    {
        $connection = $this->connections->find($command->person);

        if ($connection !== null) {
            $this->connections->remove($connection);
        }
    }
}
