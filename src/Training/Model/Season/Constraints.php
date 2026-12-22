<?php

declare(strict_types=1);

namespace Lares\Training\Model\Season;

// What the plan has to fit into, in the athlete's own words: read by whoever plans, and held by nothing.
final readonly class Constraints
{
    /**
     * @param null|float $hoursPerWeek What is usually possible.
     * @param null|float $maxHoursPerWeek What no week should go over.
     * @param list<string> $fixedDays "Tue: pool 19:00".
     * @param list<string> $limiters Injuries and weaknesses.
     * @param list<string> $notes
     */
    public function __construct(
        public ?float $hoursPerWeek = null,
        public ?float $maxHoursPerWeek = null,
        public array $fixedDays = [],
        public array $limiters = [],
        public array $notes = [],
    ) {}
}
