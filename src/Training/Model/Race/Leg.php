<?php

declare(strict_types=1);

namespace Lares\Training\Model\Race;

use Lares\Training\Model\Impossible;
use Lares\Training\Model\Sport;

// A part of the course that is raced.
final readonly class Leg
{
    /**
     * @throws Impossible When it is shorter than nothing.
     */
    public function __construct(
        public Sport $sport,
        public float $km,
    ) {
        if ($km < 0.0) {
            throw Impossible::lessThanNothing();
        }
    }
}
