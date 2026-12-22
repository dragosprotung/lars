<?php

declare(strict_types=1);

namespace Lares\Training\Projection;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\WeighIn;
use Lares\Training\Model\Garmin\Wellness;

// What Garmin says of an athlete's body, up to a day.
interface Health
{
    /**
     * @return list<Wellness> The latest days there are values of, oldest first, and no more than two weeks of them.
     */
    public function days(Person\Id $athlete, Day $until): array;

    /**
     * @return list<WeighIn> Those of the last three months, oldest first.
     */
    public function weighIns(Person\Id $athlete, Day $until): array;
}
