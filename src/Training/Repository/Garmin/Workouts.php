<?php

declare(strict_types=1);

namespace Lares\Training\Repository\Garmin;

use Lares\Training\Model\Garmin\Workout;

interface Workouts
{
    public function find(int $id): ?Workout;

    public function add(Workout $workout): void;

    public function remove(Workout $workout): void;
}
