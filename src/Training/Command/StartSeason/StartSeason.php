<?php

declare(strict_types=1);

namespace Lares\Training\Command\StartSeason;

use Lares\Core\Command\Command;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Model\Season;

// A person begins a season, and is an athlete from then on.
final readonly class StartSeason implements Command
{
    /**
     * @param non-empty-string $name
     */
    public function __construct(
        public Season\Id $id,
        public Person\Id $athlete,
        public string $name,
        public Day $start,
        public ?Day $end = null,
    ) {}
}
