<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\UntickStep;

use Lares\Core\Clock;
use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Repository\Tasks;

final readonly class UntickStepHandler implements CommandHandler
{
    public function __construct(
        private Tasks $tasks,
        private Clock $clock,
    ) {}

    public function __invoke(UntickStep $command): void
    {
        $this->tasks->get($command->task)->untickStep($command->step, $command->by, $this->clock->now());
    }
}
