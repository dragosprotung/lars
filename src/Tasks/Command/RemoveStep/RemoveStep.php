<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\RemoveStep;

use Lares\Core\Command\Command;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;

// Someone removed a step from the open round of a task.
final readonly class RemoveStep implements Command
{
    public function __construct(
        public Task\Id $task,
        public Step\Id $step,
    ) {}
}
