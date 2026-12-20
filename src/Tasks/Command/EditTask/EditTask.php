<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\EditTask;

use Lares\Core\Command\Command;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Definition;

// Someone saved what a task is in the editor.
final readonly class EditTask implements Command
{
    public function __construct(
        public Task\Id $task,
        public Definition $definition,
        public Person\Id $by,
    ) {}
}
