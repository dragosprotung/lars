<?php

declare(strict_types=1);

namespace Lares\Training\Model\Season;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Impossible;

// The days from one to another, both included.
final readonly class Span
{
    /**
     * @throws Impossible When it ends before it starts.
     */
    public function __construct(
        public Day $start,
        public Day $end,
    ) {
        if ($end->isBefore($start)) {
            throw Impossible::endsBeforeItStarts($start, $end);
        }
    }

    public function contains(Day $day): bool
    {
        return !$day->isBefore($this->start) && !$day->isAfter($this->end);
    }

    public function overlaps(self $other): bool
    {
        return !$this->end->isBefore($other->start) && !$other->end->isBefore($this->start);
    }
}
