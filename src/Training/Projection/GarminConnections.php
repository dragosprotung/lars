<?php

declare(strict_types=1);

namespace Lares\Training\Projection;

use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Connection;

interface GarminConnections
{
    // Null when the person has not connected Garmin.
    public function of(Person\Id $person): ?Connection;
}
