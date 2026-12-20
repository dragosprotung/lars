<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\CompleteTask;

use Lares\Core\Command\Command;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Task;

// Someone did a task, or ticked it for the one who did.
final readonly class CompleteTask implements Command
{
    /**
     * @param Person\Id $who Who did it.
     * @param Person\Id $by Who ticked it.
     * @param null|Day $on The day it was done, when that was not today.
     */
    public function __construct(
        public Task\Id $task,
        public Person\Id $who,
        public Person\Id $by,
        public ?Day $on = null,
        public string $note = '',
    ) {}
}
