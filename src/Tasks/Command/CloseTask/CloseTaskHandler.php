<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\CloseTask;

use Lares\Core\Clock;
use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Repository\Tasks;

final readonly class CloseTaskHandler implements CommandHandler
{
    public function __construct(
        private Tasks $tasks,
        private Clock $clock,
    ) {}

    public function __invoke(CloseTask $command): void
    {
        $this->tasks->get($command->task)->close($command->by, $this->clock->now());
    }
}
