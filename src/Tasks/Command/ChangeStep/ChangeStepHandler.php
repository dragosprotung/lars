<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\ChangeStep;

use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Repository\Tasks;

final readonly class ChangeStepHandler implements CommandHandler
{
    public function __construct(
        private Tasks $tasks,
    ) {}

    public function __invoke(ChangeStep $command): void
    {
        $this->tasks->get($command->task)->changeStep($command->step, $command->title, $command->person, $command->day);
    }
}
