<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\AddTask;

use Lares\Core\Clock;
use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Repository\Tasks;

final readonly class AddTaskHandler implements CommandHandler
{
    public function __construct(
        private Tasks $tasks,
        private Clock $clock,
    ) {}

    public function __invoke(AddTask $command): void
    {
        $this->tasks->add(
            new Task(
                $command->task,
                $command->definition,
                $command->day,
                $command->time,
                $command->by,
                $this->clock->now(),
            ),
        );
    }
}
