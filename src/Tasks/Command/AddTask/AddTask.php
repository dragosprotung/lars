<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\AddTask;

use Lares\Core\Command\Command;
use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Definition;

// Someone added a task: what it is, and when its first round is due.
final readonly class AddTask implements Command
{
    public function __construct(
        public Task\Id $task,
        public Definition $definition,
        public ?Day $day,
        public ?ClockTime $time,
        public Person\Id $by,
    ) {}
}
