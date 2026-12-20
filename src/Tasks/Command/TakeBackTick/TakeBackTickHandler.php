<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\TakeBackTick;

use Lares\Core\Clock;
use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Repository\Tasks;

final readonly class TakeBackTickHandler implements CommandHandler
{
    public function __construct(
        private Tasks $tasks,
        private Clock $clock,
    ) {}

    public function __invoke(TakeBackTick $command): void
    {
        $this->tasks->get($command->task)->takeBack($command->who, $command->by, $this->clock->now());
    }
}
