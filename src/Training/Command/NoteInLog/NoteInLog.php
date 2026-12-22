<?php

declare(strict_types=1);

namespace Lares\Training\Command\NoteInLog;

use Lares\Core\Command\Command;
use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Season;

// Something is written into the log of a season.
final readonly class NoteInLog implements Command
{
    /**
     * @param non-empty-string $note
     */
    public function __construct(
        public Season\Id $season,
        public Day $day,
        public string $note,
    ) {}
}
