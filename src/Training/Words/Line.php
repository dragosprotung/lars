<?php

declare(strict_types=1);

namespace Lares\Training\Words;

// A step of a workout in words. One that repeats says how often and holds the lines of its steps.
final readonly class Line
{
    /**
     * @param string $kind As Garmin calls it: rest, interval, repeat.
     * @param string $label What kind of step it is, in words.
     * @param string $main What is done, and how much of it.
     * @param list<string> $details The weight, the stroke, what it is done at.
     * @param list<Line> $steps
     */
    public function __construct(
        public string $kind,
        public string $label,
        public string $main,
        public array $details,
        public string $note,
        public int $times = 1,
        public bool $skipLastRest = false,
        public array $steps = [],
    ) {}
}
