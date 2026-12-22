<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin\Wellness;

// What Garmin says about one day. What it has nothing on is null.
final readonly class Readings
{
    public function __construct(
        public ?Status $status = null,
        public ?Readiness $readiness = null,
        public ?BodyBattery $bodyBattery = null,
        public ?HeartRateVariability $heartRateVariability = null,
        public ?Sleep $sleep = null,
    ) {}
}
