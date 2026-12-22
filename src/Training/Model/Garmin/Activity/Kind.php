<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin\Activity;

use Lares\Training\Model\Sport;

final readonly class Kind
{
    /**
     * @param string $type As Garmin calls it: lap_swimming, virtual_ride.
     * @param Sport $sport The plan's sport it counts as.
     */
    public function __construct(
        public string $type,
        public Sport $sport,
        public string $name = '',
        public bool $race = false,
    ) {}
}
