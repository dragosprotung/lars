<?php

declare(strict_types=1);

namespace Lares\Training\Repository\Garmin;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Activity;

interface Activities
{
    public function find(int $id): ?Activity;

    /**
     * @return list<Activity> An athlete's, on those two days and between them.
     */
    public function between(Person\Id $athlete, Day $from, Day $until): array;

    public function add(Activity $activity): void;

    public function remove(Activity $activity): void;
}
