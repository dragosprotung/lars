<?php

declare(strict_types=1);

namespace Lares\Training\Model\Season;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Impossible;
use Lares\Training\Model\Season\Week\Type;
use Psl\DateTime\Weekday;

// What one week is meant to be: its kind, and its hours with any race in it.
final readonly class Week
{
    /**
     * @throws Impossible When it does not start on a Monday, or has less than no hours.
     */
    public function __construct(
        public Day $start,
        public Type $type,
        public float $hours,
        public string $focus = '',
    ) {
        if ($start->weekday() !== Weekday::Monday) {
            throw Impossible::weekNotFromMonday($start);
        }

        if ($hours < 0.0) {
            throw Impossible::lessThanNothing();
        }
    }
}
