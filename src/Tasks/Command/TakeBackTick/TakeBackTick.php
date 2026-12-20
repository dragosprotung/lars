<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\TakeBackTick;

use Lares\Core\Command\Command;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Task;

// One person's tick on the open round of a task is taken back.
final readonly class TakeBackTick implements Command
{
    public function __construct(
        public Task\Id $task,
        public Person\Id $who,
        public Person\Id $by,
    ) {}
}
