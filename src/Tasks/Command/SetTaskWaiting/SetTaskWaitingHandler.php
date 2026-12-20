<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\SetTaskWaiting;

use Lares\Core\Clock;
use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Repository\Tasks;

final readonly class SetTaskWaitingHandler implements CommandHandler
{
    public function __construct(
        private Tasks $tasks,
        private Clock $clock,
    ) {}

    public function __invoke(SetTaskWaiting $command): void
    {
        $this->tasks->get($command->task)->wait(
            $command->by,
            $this->clock->now(),
            $command->reason,
            $command->checkAgain,
        );
    }
}
