<?php

declare(strict_types=1);

namespace Lares\Training\Projection;

use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Workout;

interface Workouts
{
    // The copy of a workout in Garmin. Null when none was made yet, or when it is another athlete's.
    public function find(int $id, Person\Id $athlete): ?Workout;
}
