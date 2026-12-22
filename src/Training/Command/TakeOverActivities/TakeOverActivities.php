<?php

declare(strict_types=1);

namespace Lares\Training\Command\TakeOverActivities;

use Lares\Core\Command\Command;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Activity;

// What Garmin has of an athlete between two days takes the place of what Lares had: one that is gone there goes here.
final readonly class TakeOverActivities implements Command
{
    /**
     * @param list<Activity> $activities
     */
    public function __construct(
        public Person\Id $athlete,
        public Day $from,
        public Day $until,
        public array $activities,
    ) {}
}
