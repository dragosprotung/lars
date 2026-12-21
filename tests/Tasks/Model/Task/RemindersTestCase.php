<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Task;

use Lares\Core\Model\House;
use Lares\Tasks\Model\Reminder;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Reminders;
use Psl\DateTime\DateTime;

abstract class RemindersTestCase extends TaskTestCase
{
    // The same task with its reminders on: at its due time, unless the settings say more.
    protected function reminding(Task $task, ?Reminders $reminders = null): Task
    {
        $task->remind($reminders ?? new Reminders(on: true));

        return $task;
    }

    // A reminder as "due 19.12.2026 18:00", on the house's clocks.
    protected static function written(Reminder $reminder): string
    {
        return (
            $reminder->kind->value
            . ' '
            . DateTime::fromTimestamp($reminder->at, House::TIMEZONE)->format('dd.MM.y HH:mm')
        );
    }
}
