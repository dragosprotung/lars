<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\RescheduleTask;

use Lares\Core\Clock;
use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Repository\Tasks;

final readonly class RescheduleTaskHandler implements CommandHandler
{
    public function __construct(
        private Tasks $tasks,
        private Clock $clock,
    ) {}

    public function __invoke(RescheduleTask $command): void
    {
        $this->tasks->get($command->task)->reschedule($command->day, $command->time, $command->by, $this->clock->now());
    }
}
