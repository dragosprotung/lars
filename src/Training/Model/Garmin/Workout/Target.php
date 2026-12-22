<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin\Workout;

// What a step is to be done at: a heart rate, a power, a pace, a cadence. Between two values, or in one of Garmin's zones.
final readonly class Target
{
    /**
     * @param string $kind As Garmin calls it: heart.rate.zone, power.zone, pace.zone, cadence.
     */
    public function __construct(
        public string $kind,
        public ?float $low = null,
        public ?float $high = null,
        public ?float $zone = null,
    ) {}
}
