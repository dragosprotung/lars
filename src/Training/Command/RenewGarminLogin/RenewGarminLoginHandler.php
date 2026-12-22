<?php

declare(strict_types=1);

namespace Lares\Training\Command\RenewGarminLogin;

use Lares\Core\Command\CommandHandler;
use Lares\Training\Repository\Garmin\Connections;

final readonly class RenewGarminLoginHandler implements CommandHandler
{
    public function __construct(
        private Connections $connections,
    ) {}

    public function __invoke(RenewGarminLogin $command): void
    {
        $this->connections->find($command->person)?->renew($command->was, $command->sealed);
    }
}
