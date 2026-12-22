<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin\Wellness;

// How the training of the last weeks works on the athlete. The words are Garmin's.
final readonly class Status
{
    public function __construct(
        public string $status = '',
        public string $phrase = '',
        public ?float $acuteLoad = null,
        public ?float $chronicLoad = null,
        public string $loadRatio = '',
    ) {}
}
