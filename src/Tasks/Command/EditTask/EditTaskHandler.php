<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\EditTask;

use Lares\Core\Clock;
use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Repository\Tasks;

final readonly class EditTaskHandler implements CommandHandler
{
    public function __construct(
        private Tasks $tasks,
        private Clock $clock,
    ) {}

    public function __invoke(EditTask $command): void
    {
        $this->tasks->get($command->task)->edit($command->definition, $command->by, $this->clock->now());
    }
}
