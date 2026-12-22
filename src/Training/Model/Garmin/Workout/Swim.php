<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin\Workout;

// How a step is swum.
final readonly class Swim
{
    /**
     * @param string $stroke As Garmin calls it: free, any_stroke.
     * @param string $equipment As Garmin calls it: fins, paddles.
     */
    public function __construct(
        public string $stroke = '',
        public string $equipment = '',
        public ?float $intensity = null,
    ) {}
}
