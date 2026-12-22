<?php

declare(strict_types=1);

namespace Lares\Training\Command\EndGarminLogin;

use Lares\Core\Clock;
use Lares\Core\Command\CommandHandler;
use Lares\Training\Repository\Garmin\Connections;

final readonly class EndGarminLoginHandler implements CommandHandler
{
    public function __construct(
        private Connections $connections,
        private Clock $clock,
    ) {}

    public function __invoke(EndGarminLogin $command): void
    {
        $this->connections->find($command->person)?->end($command->was, $this->clock->now());
    }
}
