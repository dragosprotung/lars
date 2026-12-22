<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin\Activity;

final readonly class Effort
{
    /**
     * @param null|float $load Garmin's training load.
     */
    public function __construct(
        public float $minutes,
        public ?float $km = null,
        public ?int $heartRate = null,
        public ?float $load = null,
    ) {}
}
