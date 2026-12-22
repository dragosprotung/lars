<?php

declare(strict_types=1);

namespace Lares\Training\Command\TakeOverWorkouts;

use Lares\Core\Command\Command;
use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Garmin\Workout;

// Garmin has said what some workouts are, and that others are gone.
final readonly class TakeOverWorkouts implements Command
{
    /**
     * @param list<Workout> $workouts
     * @param list<int> $gone
     */
    public function __construct(
        public array $workouts,
        public array $gone,
        public Day $today,
    ) {}
}
