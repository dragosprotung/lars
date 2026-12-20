<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\TickStep;

use Lares\Core\Clock;
use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Repository\Tasks;

final readonly class TickStepHandler implements CommandHandler
{
    public function __construct(
        private Tasks $tasks,
        private Clock $clock,
    ) {}

    public function __invoke(TickStep $command): void
    {
        $this->tasks->get($command->task)->tickStep($command->step, $command->who, $command->by, $this->clock->now());
    }
}
