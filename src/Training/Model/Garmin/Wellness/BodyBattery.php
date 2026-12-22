<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin\Wellness;

// The energy left, of 100. The words are Garmin's.
final readonly class BodyBattery
{
    public function __construct(
        public ?float $current = null,
        public ?float $high = null,
        public ?float $low = null,
        public ?float $charged = null,
        public ?float $drained = null,
    ) {}
}
