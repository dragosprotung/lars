<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\SetReminders;

use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Repository\Tasks;

final readonly class SetRemindersHandler implements CommandHandler
{
    public function __construct(
        private Tasks $tasks,
    ) {}

    public function __invoke(SetReminders $command): void
    {
        $this->tasks->get($command->task)->remind($command->reminders);
    }
}
