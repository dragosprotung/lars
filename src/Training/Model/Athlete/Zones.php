<?php

declare(strict_types=1);

namespace Lares\Training\Model\Athlete;

// An athlete's zones, by what they are counted in. An empty list is one that is not settled yet.
final readonly class Zones
{
    /**
     * @param list<Zone> $swim Seconds for 100 m.
     * @param list<Zone> $bike Watts.
     * @param list<Zone> $run Seconds for a kilometre.
     * @param list<Zone> $heartRateBike
     * @param list<Zone> $heartRateRun
     */
    public function __construct(
        public array $swim = [],
        public array $bike = [],
        public array $run = [],
        public array $heartRateBike = [],
        public array $heartRateRun = [],
    ) {}
}
