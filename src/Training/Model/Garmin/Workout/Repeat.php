<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin\Workout;

// Steps that are done several times over.
final readonly class Repeat
{
    /**
     * @param int<1, max> $times
     * @param list<Step> $steps
     */
    public function __construct(
        public int $times,
        public array $steps,
        public bool $skipLastRest = false,
    ) {}
}
