<?php

declare(strict_types=1);

namespace Lares\Training\Model\Race;

use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;

// What is raced, where and when: what its organiser says about it.
final readonly class Event
{
    /**
     * @param non-empty-string $name
     * @param string $distance In the words it is known by: 70.3, OD, 10 km.
     * @param bool $confirmed Whether its day is announced.
     */
    public function __construct(
        public string $name,
        public Day $day,
        public Discipline $discipline,
        public string $distance = '',
        public string $location = '',
        public ?ClockTime $start = null,
        public bool $confirmed = true,
        public string $url = '',
    ) {}
}
