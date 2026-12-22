<?php

declare(strict_types=1);

namespace Lares\Training\Repository\Garmin;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\WeighIn;

interface WeighIns
{
    public function find(Person\Id $athlete, Day $day): ?WeighIn;

    public function add(WeighIn $weighIn): void;
}
