<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\SkipTask;

use Lares\Core\Clock;
use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Repository\Tasks;

final readonly class SkipTaskHandler implements CommandHandler
{
    public function __construct(
        private Tasks $tasks,
        private Clock $clock,
    ) {}

    public function __invoke(SkipTask $command): void
    {
        $this->tasks->get($command->task)->skip($command->by, $this->clock->now());
    }
}
