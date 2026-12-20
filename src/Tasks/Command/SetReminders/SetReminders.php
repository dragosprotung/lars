<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\SetReminders;

use Lares\Core\Command\Command;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Reminders;

// Someone set when a task reminds its people.
final readonly class SetReminders implements Command
{
    public function __construct(
        public Task\Id $task,
        public Reminders $reminders,
    ) {}
}
