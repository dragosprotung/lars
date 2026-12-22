<?php

declare(strict_types=1);

namespace Lares\Training\Command\NoteInLog;

use Lares\Core\Command\CommandHandler;
use Lares\Training\Repository\Seasons;

final readonly class NoteInLogHandler implements CommandHandler
{
    public function __construct(
        private Seasons $seasons,
    ) {}

    public function __invoke(NoteInLog $command): void
    {
        $this->seasons->find($command->season)?->note($command->day, $command->note);
    }
}
