<?php

declare(strict_types=1);

namespace Lares\Tasks\Projection;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Task;

interface Rounds
{
    /**
     * @return list<Round> Every round that has not ended, with its task, its steps and its ticks.
     */
    public function open(): array;

    /**
     * @return list<Round> The rounds that were done on that day, as the house counts its days.
     */
    public function doneOn(Day $day): array;

    /**
     * @return list<Round> The latest rounds of the tasks that have ended, done or closed: the latest first, and not more than a few hundred.
     */
    public function ended(): array;

    // The latest round of a task: the open one, or the last one of a task that has ended. Null when there is no such task.
    public function latestOf(Task\Id $task): ?Round;
}
