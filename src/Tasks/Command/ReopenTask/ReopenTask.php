<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\ReopenTask;

use Lares\Core\Command\Command;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Task;

// A task that had ended is open again.
final readonly class ReopenTask implements Command
{
    public function __construct(
        public Task\Id $task,
        public Person\Id $by,
    ) {}
}
