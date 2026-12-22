<?php

declare(strict_types=1);

namespace Lares\Training\Command\PlanWeeks;

use Lares\Core\Command\Command;
use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Season;
use Lares\Training\Model\Season\Week;

// Some weeks of a season get another target. The others stay as they are.
final readonly class PlanWeeks implements Command
{
    /**
     * @param list<Week> $weeks
     * @param list<Day> $removed The Mondays of those that are to have no target.
     */
    public function __construct(
        public Season\Id $season,
        public array $weeks,
        public array $removed = [],
    ) {}
}
