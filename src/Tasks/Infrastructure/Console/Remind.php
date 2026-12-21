<?php

declare(strict_types=1);

namespace Lares\Tasks\Infrastructure\Console;

use Lares\Tasks\Schedule\SendReminders;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `tasks:remind` does once, by hand, what the worker does every minute: it sends the reminders that are due.
 * For a look at what would go out, and for a machine without a worker.
 */
#[AsCommand(name: 'tasks:remind', description: 'Sends the reminders that are due now')]
final readonly class Remind
{
    public function __construct(
        private SendReminders $send,
    ) {}

    public function __invoke(SymfonyStyle $io): int
    {
        $io->success(($this->send)() . ' sent.');

        return Command::SUCCESS;
    }
}
