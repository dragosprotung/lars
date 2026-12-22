<?php

declare(strict_types=1);

namespace Lares\Training\Command\ChangeSeason;

use Lares\Core\Command\Command;
use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Season;
use Lares\Training\Model\Season\Constraints;
use Lares\Training\Model\Season\Goal;
use Lares\Training\Model\Season\Phase;

// The frame of a season: when it is, what it is for, what it has to fit into, and its phases.
final readonly class ChangeSeason implements Command
{
    /**
     * @param list<Goal> $goals
     * @param list<Phase> $phases
     */
    public function __construct(
        public Season\Id $season,
        public ?Day $start,
        public ?Day $end,
        public array $goals,
        public Constraints $constraints,
        public array $phases,
    ) {}
}
