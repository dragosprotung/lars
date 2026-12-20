<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\RemoveStep;

use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Repository\Tasks;

final readonly class RemoveStepHandler implements CommandHandler
{
    public function __construct(
        private Tasks $tasks,
    ) {}

    public function __invoke(RemoveStep $command): void
    {
        $this->tasks->get($command->task)->removeStep($command->step);
    }
}
