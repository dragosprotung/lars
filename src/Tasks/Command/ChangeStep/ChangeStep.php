<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\ChangeStep;

use Lares\Core\Command\Command;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;

// Someone changed a step: its title, its person or its day.
final readonly class ChangeStep implements Command
{
    /**
     * @param non-empty-string $title
     */
    public function __construct(
        public Task\Id $task,
        public Step\Id $step,
        public string $title,
        public ?Person\Id $person = null,
        public ?Day $day = null,
    ) {}
}
