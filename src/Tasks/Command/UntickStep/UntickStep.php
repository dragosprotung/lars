<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\UntickStep;

use Lares\Core\Command\Command;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;

// The tick of a step is taken back.
final readonly class UntickStep implements Command
{
    public function __construct(
        public Task\Id $task,
        public Step\Id $step,
        public Person\Id $by,
    ) {}
}
