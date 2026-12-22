<?php

declare(strict_types=1);

namespace Lares\Training\Command\DivideIntoZones;

use Lares\Core\Command\Command;
use Lares\Core\Model\Person;
use Lares\Training\Model\Athlete\Zones;

// An athlete gets other zones.
final readonly class DivideIntoZones implements Command
{
    public function __construct(
        public Person\Id $athlete,
        public Zones $zones,
    ) {}
}
