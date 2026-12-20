<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\SkipTask;

use Lares\Core\Command\Command;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Task;

// Someone left this round of a repeating task out.
final readonly class SkipTask implements Command
{
    public function __construct(
        public Task\Id $task,
        public Person\Id $by,
    ) {}
}
