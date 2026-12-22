<?php

declare(strict_types=1);

namespace Lares\Training\Command\DivideIntoZones;

use Lares\Core\Command\CommandHandler;
use Lares\Training\Repository\Athletes;

final readonly class DivideIntoZonesHandler implements CommandHandler
{
    public function __construct(
        private Athletes $athletes,
    ) {}

    public function __invoke(DivideIntoZones $command): void
    {
        $this->athletes->find($command->athlete)?->divideInto($command->zones);
    }
}
