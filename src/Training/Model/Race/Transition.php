<?php

declare(strict_types=1);

namespace Lares\Training\Model\Race;

use Lares\Training\Model\Impossible;

// The change between two legs, with how long it is expected to take.
final readonly class Transition
{
    /**
     * @param non-empty-string $name T1 or T2.
     *
     * @throws Impossible When it is shorter than nothing.
     */
    public function __construct(
        public string $name,
        public int $seconds,
    ) {
        if ($seconds < 0) {
            throw Impossible::lessThanNothing();
        }
    }
}
