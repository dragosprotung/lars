<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin\Wellness;

// In milliseconds, against what is usual for the athlete. The words are Garmin's.
final readonly class HeartRateVariability
{
    public function __construct(
        public ?float $lastNight = null,
        public ?float $weekly = null,
        public string $status = '',
        public ?float $usualLow = null,
        public ?float $usualHigh = null,
    ) {}
}
