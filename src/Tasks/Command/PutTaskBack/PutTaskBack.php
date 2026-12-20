<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\PutTaskBack;

use Lares\Core\Command\Command;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Task;

// A task is no longer in progress or waiting: it is simply open again.
final readonly class PutTaskBack implements Command
{
    public function __construct(
        public Task\Id $task,
        public Person\Id $by,
    ) {}
}
