<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\AddStep;

use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Repository\Tasks;

final readonly class AddStepHandler implements CommandHandler
{
    public function __construct(
        private Tasks $tasks,
    ) {}

    public function __invoke(AddStep $command): void
    {
        $this->tasks->get($command->task)->addStep($command->step, $command->title, $command->person, $command->day);
    }
}
