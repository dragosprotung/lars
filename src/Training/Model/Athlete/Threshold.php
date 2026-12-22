<?php

declare(strict_types=1);

namespace Lares\Training\Model\Athlete;

use Lares\Core\Model\Calendar\Day;

// One result of a test, or an estimate: what was measured, how much, and on which day.
final readonly class Threshold
{
    /**
     * @param string $how The test or where the value is from: "400/200 test", "Garmin".
     */
    public function __construct(
        public Metric $metric,
        public float $value,
        public Day $day,
        public string $how = '',
    ) {}
}
