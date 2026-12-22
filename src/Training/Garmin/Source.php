<?php

declare(strict_types=1);

namespace Lares\Training\Garmin;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Activity;
use Lares\Training\Model\Garmin\WeighIn;
use Lares\Training\Model\Garmin\Wellness;
use Lares\Training\Model\Garmin\Workout;
use Psl\DateTime\Timestamp;

// What an athlete has at Garmin, as the models Lares keeps of it. It is only ever read.
interface Source
{
    /**
     * @throws Trouble
     */
    public function wellness(Person\Id $athlete, Day $day, Timestamp $now): Wellness;

    /**
     * @return list<WeighIn> The last one of each day, from the first day to the last, both included.
     *
     * @throws Trouble
     */
    public function weighIns(Person\Id $athlete, Day $from, Day $until): array;

    /**
     * @return list<Activity> From the first day to the last, both included.
     *
     * @throws Trouble
     */
    public function activities(Person\Id $athlete, Day $from, Day $until): array;

    /**
     * @return list<int> Every workout in the athlete's library.
     *
     * @throws Trouble
     */
    public function workouts(Person\Id $athlete): array;

    /**
     * @throws Trouble
     */
    public function workout(Person\Id $athlete, int $id): Workout;
}
