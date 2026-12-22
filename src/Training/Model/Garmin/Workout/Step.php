<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin\Workout;

final readonly class Step
{
    /**
     * @param string $type As Garmin calls it: warmup, interval, rest, cooldown, repeat.
     * @param null|Target $second What is to be held beside the first, such as a cadence.
     */
    public function __construct(
        public string $type,
        public string $description = '',
        public ?End $end = null,
        public ?Exercise $exercise = null,
        public ?Swim $swim = null,
        public ?Target $target = null,
        public ?Target $second = null,
        public ?Repeat $repeat = null,
    ) {}
}
