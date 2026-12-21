<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\NoteReminders;

use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Repository\Tasks;

final readonly class NoteRemindersHandler implements CommandHandler
{
    public function __construct(
        private Tasks $tasks,
    ) {}

    public function __invoke(NoteReminders $command): void
    {
        $this->tasks->find($command->task)?->reminded($command->until);
    }
}
