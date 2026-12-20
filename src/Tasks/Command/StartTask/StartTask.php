<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\StartTask;

use Lares\Core\Command\Command;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Task;

// Someone started on a task: it is in progress from now.
final readonly class StartTask implements Command
{
    public function __construct(
        public Task\Id $task,
        public Person\Id $by,
    ) {}
}
