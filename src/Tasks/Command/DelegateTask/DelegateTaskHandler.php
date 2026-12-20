<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\DelegateTask;

use Lares\Core\Clock;
use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Repository\Tasks;

final readonly class DelegateTaskHandler implements CommandHandler
{
    public function __construct(
        private Tasks $tasks,
        private Clock $clock,
    ) {}

    public function __invoke(DelegateTask $command): void
    {
        $this->tasks->get($command->task)->delegate($command->to, $command->by, $this->clock->now());
    }
}
