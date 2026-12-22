<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Import;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Infrastructure\Fields;
use Lares\Training\Model\Impossible;
use Lares\Training\Model\Season;
use Lares\Training\Model\Session;
use Lares\Training\Model\Session\Amount;
use Lares\Training\Model\Session\Definition;
use Lares\Training\Model\Session\Done;
use Lares\Training\Model\Session\GarminWorkout;
use Lares\Training\Model\Session\ZwiftWorkout;
use Lares\Training\Model\Sport;
use Psl\Type;

// A session as the old platform's `plan.json` has it.
final readonly class SessionEntry
{
    /**
     * @param array<string, int> $taken How many sessions each day has so far.
     */
    public static function read(Fields $entry, Season\Id $season, array $taken): Session
    {
        $day = $entry->made('date', Day::fromString(...));
        $session = new Session(
            Session\Id::generate(),
            $season,
            $day,
            $taken[$day->asString()] ?? 0,
            new Definition(
                $entry->take('sport', Type\backed_enum(Sport::class)),
                $entry->text('title'),
                $entry->object('planned', self::amount(...)),
                self::workout($entry),
                $entry->text('notes'),
            ),
        );
        $done = $entry->object('done', self::done(...));
        $skipped = $entry->maybe('skipped', Type\bool()) ?? false;

        if ($done !== null && $skipped) {
            throw Impossible::doneAndSkipped($day);
        }

        if ($done !== null) {
            $session->complete($done);
        }

        if ($skipped) {
            $session->skip();
        }

        return $session;
    }

    private static function amount(Fields $amount): Amount
    {
        return new Amount($amount->take('min', Type\float()), $amount->number('km'));
    }

    private static function done(Fields $done): Done
    {
        return new Done(self::amount($done), $done->maybe('avgHr', Type\int()), $done->maybe('garminId', Type\int()));
    }

    // One that has both keeps the second as a field nobody took, and so is refused.
    private static function workout(Fields $entry): GarminWorkout|ZwiftWorkout|null
    {
        $garmin = $entry->maybe('workoutId', Type\int());

        return $garmin !== null
            ? new GarminWorkout($garmin)
            : $entry->object(
                'zwiftWorkout',
                static fn(Fields $zwift): ZwiftWorkout => new ZwiftWorkout(
                    $zwift->take('name', Type\non_empty_string()),
                    $zwift->text('url'),
                ),
            );
    }
}
