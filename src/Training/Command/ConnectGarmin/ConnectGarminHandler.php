<?php

declare(strict_types=1);

namespace Lares\Training\Command\ConnectGarmin;

use Lares\Core\Clock;
use Lares\Core\Command\CommandHandler;
use Lares\Training\Model\Garmin\Connection;
use Lares\Training\Repository\Garmin\Connections;
use Psl\Str;

final readonly class ConnectGarminHandler implements CommandHandler
{
    public function __construct(
        private Connections $connections,
        private Clock $clock,
    ) {}

    public function __invoke(ConnectGarmin $command): void
    {
        $connection = $this->connections->find($command->person);
        $connection?->connectAnew($command->sealed, $this->clock->now());

        if ($connection === null) {
            $connection = new Connection($command->person, $command->sealed, $this->clock->now());
            $this->connections->add($connection);
        }

        $connection->call(Str\slice($command->name, offset: 0, length: Connection::NAME_MAX_LENGTH));
    }
}
