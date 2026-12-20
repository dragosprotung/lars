<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\ArrangeSteps;

use Lares\Core\Command\Command;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;

// Someone put the steps of a task in another order.
final readonly class ArrangeSteps implements Command
{
    /**
     * @param list<Step\Id> $first These come first, in this order; the rest follow in the order they had.
     */
    public function __construct(
        public Task\Id $task,
        public array $first,
    ) {}
}
