<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\CloseTask;

use Lares\Core\Command\Command;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Task;

// A task is not done and no longer needed: it ends, and so does its series.
final readonly class CloseTask implements Command
{
    public function __construct(
        public Task\Id $task,
        public Person\Id $by,
    ) {}
}
