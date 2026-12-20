<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\CompleteTask;

use Lares\Core\Clock;
use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Repository\Tasks;

final readonly class CompleteTaskHandler implements CommandHandler
{
    public function __construct(
        private Tasks $tasks,
        private Clock $clock,
    ) {}

    public function __invoke(CompleteTask $command): void
    {
        $this->tasks->get($command->task)->complete(
            $command->who,
            $command->by,
            $this->clock->now(),
            $command->on,
            $command->note,
        );
    }
}
