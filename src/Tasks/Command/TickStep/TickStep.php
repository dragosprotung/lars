<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\TickStep;

use Lares\Core\Command\Command;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;

// Someone did a step, or ticked it for the one who did.
final readonly class TickStep implements Command
{
    /**
     * @param Person\Id $who Who did it.
     * @param Person\Id $by Who ticked it.
     */
    public function __construct(
        public Task\Id $task,
        public Step\Id $step,
        public Person\Id $who,
        public Person\Id $by,
    ) {}
}
