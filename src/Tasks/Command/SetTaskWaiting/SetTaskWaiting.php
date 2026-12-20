<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\SetTaskWaiting;

use Lares\Core\Command\Command;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Task;

// A task waits: for someone, for something, or until a day to look at it again.
final readonly class SetTaskWaiting implements Command
{
    public function __construct(
        public Task\Id $task,
        public Person\Id $by,
        public string $reason = '',
        public ?Day $checkAgain = null,
    ) {}
}
