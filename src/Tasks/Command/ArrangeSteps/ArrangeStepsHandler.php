<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\ArrangeSteps;

use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Repository\Tasks;

final readonly class ArrangeStepsHandler implements CommandHandler
{
    public function __construct(
        private Tasks $tasks,
    ) {}

    public function __invoke(ArrangeSteps $command): void
    {
        $this->tasks->get($command->task)->arrangeSteps(...$command->first);
    }
}
