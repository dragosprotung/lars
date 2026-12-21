<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\NoteReminders;

use Lares\Core\Command\Command;
use Lares\Tasks\Model\Task;
use Psl\DateTime\Timestamp;

// A task's reminders up to a moment were sent, so they are not owed again.
final readonly class NoteReminders implements Command
{
    /**
     * @param Timestamp $until The moment they were worked out for, and not the one they left at:
     *                         what became due in between is still owed.
     */
    public function __construct(
        public Task\Id $task,
        public Timestamp $until,
    ) {}
}
