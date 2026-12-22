<?php

declare(strict_types=1);

namespace Lares\Training\Model\Session;

// A workout in Garmin that a session is done by.
final readonly class GarminWorkout
{
    public function __construct(
        public int $id,
    ) {}
}
