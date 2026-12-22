<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin\Workout;

// What is done in a step of strength.
final readonly class Exercise
{
    /**
     * @param string $name As Garmin calls it: GOBLET_SQUAT. Empty when only its category is known.
     */
    public function __construct(
        public string $name = '',
        public string $category = '',
        public ?float $weightKg = null,
    ) {}
}
