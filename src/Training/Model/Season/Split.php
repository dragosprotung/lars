<?php

declare(strict_types=1);

namespace Lares\Training\Model\Season;

// How a phase's hours are shared among the sports, in percent. Null: nothing is said about that sport.
final readonly class Split
{
    public function __construct(
        public ?float $swim = null,
        public ?float $bike = null,
        public ?float $run = null,
        public ?float $strength = null,
    ) {}
}
