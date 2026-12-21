<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\EditTask;

use Lares\Core\Clock;
use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Repository\Tasks;

final readonly class EditTaskHandler implements CommandHandler
{
    public function __construct(
        private Tasks $tasks,
        private Clock $clock,
    ) {}

    /**
     * The date and what the task is are saved together, and each needs the other to fit: a rule needs a date to count from.
     * So a new date is set first and the task changed after, and a date that is taken away goes last,
     * once the task no longer repeats.
     */
    public function __invoke(EditTask $command): void
    {
        $task = $this->tasks->get($command->task);
        $round = $task->round();
        $now = $this->clock->now();

        $moved =
            !$task->isEnded()
            && (
                $round->day()?->asString() !== $command->day?->asString()
                || $round->time()?->asString() !== $command->time?->asString()
            );

        if ($moved && $command->day !== null) {
            $task->reschedule($command->day, $command->time, $command->by, $now);
        }

        $task->edit($command->definition, $command->by, $now);

        if ($moved && $command->day === null) {
            $task->reschedule(null, $command->time, $command->by, $now);
        }
    }
}
