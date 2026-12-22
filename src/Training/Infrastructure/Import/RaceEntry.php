<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Import;

use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Training\Infrastructure\Fields;
use Lares\Training\Model\Race;
use Lares\Training\Model\Race\Aim;
use Lares\Training\Model\Race\Discipline;
use Lares\Training\Model\Race\Event;
use Lares\Training\Model\Race\Leg;
use Lares\Training\Model\Race\Priority;
use Lares\Training\Model\Race\Transition;
use Lares\Training\Model\Season;
use Lares\Training\Model\Sport;
use Psl\Iter;
use Psl\Regex;
use Psl\Str;
use Psl\Type;
use UnexpectedValueException;

// A race as the old platform's `plan.json` has it.
final readonly class RaceEntry
{
    public static function read(Fields $entry, Season\Id $season): Race
    {
        $race = new Race(
            Race\Id::generate(),
            $season,
            new Event(
                $entry->take('name', Type\non_empty_string()),
                $entry->made('date', Day::fromString(...)),
                $entry->take('sport', Type\backed_enum(Discipline::class)),
                $entry->text('distance'),
                $entry->text('location'),
                $entry->maybeMade('startTime', ClockTime::fromString(...)),
                $entry->maybe('confirmed', Type\bool()) ?? true,
                $entry->text('url'),
            ),
            new Aim(
                $entry->take('priority', Type\backed_enum(Priority::class)),
                $entry->maybeMade('goalTime', self::seconds(...)),
                $entry->text('goal'),
            ),
        );
        $race->runOver($entry->objects('course', self::part(...)));
        $race->notSignedUp($entry->maybeMade('signUpReminder', Day::fromString(...)));

        if ($entry->take('registered', Type\bool())) {
            $race->signUp();
        }

        $race->isGarminEvent($entry->maybe('garminEventId', Type\string()));
        $race->finishWith($entry->text('result'));
        $race->describe($entry->text('notes'));

        return $race;
    }

    private static function part(Fields $part): Leg|Transition
    {
        $transition = $part->maybe('transition', Type\non_empty_string());

        return (
            $transition === null
                ? new Leg($part->take('sport', Type\backed_enum(Sport::class)), $part->take('km', Type\float()))
                : new Transition($transition, $part->made('time', self::seconds(...)))
        );
    }

    /**
     * @param string $time 2:30, or 5:00:00 with hours.
     *
     * @return int<0, max>
     */
    private static function seconds(string $time): int
    {
        if (!Regex\matches($time, pattern: '/^(\d{1,2}:)?\d{1,2}:[0-5]\d$/')) {
            throw new UnexpectedValueException(Str\format('"%s" is no time written as 2:30 or 5:00:00.', $time));
        }

        return Type\uint()->coerce(Iter\reduce(
            Str\split($time, delimiter: ':'),
            static fn(int $seconds, string $part): int => ($seconds * 60) + (int) $part,
            initial: 0,
        ));
    }
}
