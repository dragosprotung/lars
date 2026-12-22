<?php

declare(strict_types=1);

namespace Lares\Training\Command\SaveSessions;

use Lares\Core\Command\Command;
use Lares\Training\Model\Season;

// Sessions of a season are planned, changed or moved: all of them or, when one can not be, none.
final readonly class SaveSessions implements Command
{
    /**
     * @param list<Planned> $sessions
     */
    public function __construct(
        public Season\Id $season,
        public array $sessions,
    ) {}
}
