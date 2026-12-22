<?php

declare(strict_types=1);

namespace Lares\Training\Model\Session;

use Lares\Training\Model\Impossible;

// How much of a sport: its time, and its distance where it has one.
final readonly class Amount
{
    /**
     * @throws Impossible When either is less than nothing.
     */
    public function __construct(
        public float $minutes,
        public ?float $km = null,
    ) {
        if ($minutes < 0.0 || $km !== null && $km < 0.0) {
            throw Impossible::lessThanNothing();
        }
    }
}
