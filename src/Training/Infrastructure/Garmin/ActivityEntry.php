<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Garmin;

use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Infrastructure\Fields;
use Lares\Training\Model\Garmin\Activity;
use Lares\Training\Model\Garmin\Activity\Effort;
use Lares\Training\Model\Garmin\Activity\Kind;
use Lares\Training\Model\Sport;
use Psl\Type;

// An activity as the bridge to Garmin writes it.
final readonly class ActivityEntry
{
    public static function read(Fields $entry, Person\Id $athlete): Activity
    {
        return new Activity(
            $entry->take('id', Type\int()),
            $athlete,
            $entry->made('date', Day::fromString(...)),
            $entry->maybeMade('start', ClockTime::fromString(...)),
            new Kind(
                $entry->take('type', Type\string()),
                $entry->take('sport', Type\backed_enum(Sport::class)),
                $entry->text('name'),
                $entry->maybe('race', Type\bool()) ?? false,
            ),
            new Effort(
                $entry->take('min', Type\float()),
                $entry->number('km'),
                $entry->maybe('avgHr', Type\int()),
                $entry->number('load'),
            ),
        );
    }
}
