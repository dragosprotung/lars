<?php

declare(strict_types=1);

namespace Lares\Training\Model\Athlete;

use Lares\Training\Model\Impossible;

// One zone of training, in the unit of what it is counted in. A bound that is null is open.
final readonly class Zone
{
    /**
     * @param non-empty-string $zone Z1 to Z5.
     *
     * @throws Impossible When it has no bound at all.
     */
    public function __construct(
        public string $zone,
        public string $name = '',
        public ?float $min = null,
        public ?float $max = null,
    ) {
        if ($min === null && $max === null) {
            throw Impossible::zoneWithoutBounds($zone);
        }
    }
}
