<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\EditTask;

use Lares\Core\Command\Command;
use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Definition;

// Someone saved a task in the editor: what it is, and when its open round is due.
final readonly class EditTask implements Command
{
    /**
     * @param null|Day $day The open round's date as the editor has it. A task that has ended keeps the date it ended with.
     */
    public function __construct(
        public Task\Id $task,
        public Definition $definition,
        public ?Day $day,
        public ?ClockTime $time,
        public Person\Id $by,
    ) {}
}
