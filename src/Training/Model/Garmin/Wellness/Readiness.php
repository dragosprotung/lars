<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin\Wellness;

// How ready for training the athlete is, of 100. The words are Garmin's.
final readonly class Readiness
{
    public function __construct(
        public ?float $score = null,
        public string $level = '',
        public string $feedback = '',
        public ?float $recoveryHours = null,
    ) {}
}
