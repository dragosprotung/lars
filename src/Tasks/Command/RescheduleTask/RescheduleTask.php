<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\RescheduleTask;

use Lares\Core\Command\Command;
use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Task;

// Someone gave the open round of a task another date. A repeating task goes on from there.
final readonly class RescheduleTask implements Command
{
    public function __construct(
        public Task\Id $task,
        public ?Day $day,
        public ?ClockTime $time,
        public Person\Id $by,
    ) {}
}
