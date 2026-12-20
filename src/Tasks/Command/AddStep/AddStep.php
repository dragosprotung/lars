<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\AddStep;

use Lares\Core\Command\Command;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;

// Someone added a step to the open round of a task.
final readonly class AddStep implements Command
{
    /**
     * @param non-empty-string $title
     * @param null|Person\Id $person Null: the step follows the round's people.
     * @param null|Day $day Null: the step follows the round's date.
     */
    public function __construct(
        public Task\Id $task,
        public Step\Id $step,
        public string $title,
        public ?Person\Id $person = null,
        public ?Day $day = null,
    ) {}
}
