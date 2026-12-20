<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\CloneTask;

use Lares\Core\Command\Command;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Task;

// Someone made a new task out of an existing one.
final readonly class CloneTask implements Command
{
    /**
     * @param Task\Id $as The id of the new task.
     */
    public function __construct(
        public Task\Id $task,
        public Task\Id $as,
        public Person\Id $by,
    ) {}
}
