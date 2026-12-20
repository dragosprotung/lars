<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\CloneTask;

use Lares\Core\Clock;
use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Repository\Tasks;

final readonly class CloneTaskHandler implements CommandHandler
{
    public function __construct(
        private Tasks $tasks,
        private Clock $clock,
    ) {}

    public function __invoke(CloneTask $command): void
    {
        $this->tasks->add($this->tasks->get($command->task)->cloneAs($command->as, $command->by, $this->clock->now()));
    }
}
