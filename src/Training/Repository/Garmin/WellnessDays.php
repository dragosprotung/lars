<?php

declare(strict_types=1);

namespace Lares\Training\Repository\Garmin;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Wellness;

interface WellnessDays
{
    public function find(Person\Id $athlete, Day $day): ?Wellness;

    public function add(Wellness $wellness): void;
}
