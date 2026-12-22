<?php

declare(strict_types=1);

namespace Lares\Training\Model\Race;

// What the race is for the athlete.
final readonly class Aim
{
    /**
     * @param null|int<0, max> $seconds The finish time that is aimed for.
     * @param string $goal An aim that is no time: "AG podium".
     */
    public function __construct(
        public Priority $priority,
        public ?int $seconds = null,
        public string $goal = '',
    ) {}
}
