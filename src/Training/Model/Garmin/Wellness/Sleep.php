<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin\Wellness;

// The night before. The words are Garmin's.
final readonly class Sleep
{
    public function __construct(
        public ?float $score = null,
        public string $quality = '',
        public ?float $minutes = null,
    ) {}
}
