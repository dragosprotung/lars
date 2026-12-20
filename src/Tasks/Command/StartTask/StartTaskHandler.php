<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\StartTask;

use Lares\Core\Clock;
use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Repository\Tasks;

final readonly class StartTaskHandler implements CommandHandler
{
    public function __construct(
        private Tasks $tasks,
        private Clock $clock,
    ) {}

    public function __invoke(StartTask $command): void
    {
        $this->tasks->get($command->task)->start($command->by, $this->clock->now());
    }
}
