<?php

declare(strict_types=1);

namespace Lares\Training\Projection;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;

// What Lares has of an athlete's Garmin already, as far as it says what to ask for next.
interface GarminCopies
{
    // The day of the latest activity. Null when there is none yet.
    public function lastActivity(Person\Id $athlete): ?Day;

    // The latest day with values of wellness. Null when there is none yet.
    public function lastWellness(Person\Id $athlete): ?Day;

    /**
     * @return array<int, Day> The workouts sessions of the athlete are done by, each with the last day it is planned on.
     */
    public function plannedWorkouts(Person\Id $athlete): array;

    /**
     * @return list<int> The workouts there is a copy of, those that are gone from Garmin included.
     */
    public function workouts(Person\Id $athlete): array;
}
