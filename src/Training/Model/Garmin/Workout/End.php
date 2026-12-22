<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin\Workout;

// What ends a step.
final readonly class End
{
    /**
     * @param string $kind As Garmin calls it: distance, time, reps, lap.button, fixed.rest.
     * @param null|float $value Metres, seconds or repetitions, as the kind says.
     */
    public function __construct(
        public string $kind,
        public ?float $value = null,
    ) {}
}
