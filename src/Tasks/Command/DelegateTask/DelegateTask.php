<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\DelegateTask;

use Lares\Core\Command\Command;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Task;

// Someone handed the open round of a task to one person, or back to the task's people.
final readonly class DelegateTask implements Command
{
    /**
     * @param null|Person\Id $to Null: back to the task's people.
     */
    public function __construct(
        public Task\Id $task,
        public ?Person\Id $to,
        public Person\Id $by,
    ) {}
}
