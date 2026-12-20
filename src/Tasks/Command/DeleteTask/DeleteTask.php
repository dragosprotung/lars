<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\DeleteTask;

use Lares\Core\Command\Command;
use Lares\Tasks\Model\Task;

// Someone deleted a task, with all it ever was.
final readonly class DeleteTask implements Command
{
    public function __construct(
        public Task\Id $task,
    ) {}
}
