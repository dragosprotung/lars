<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Import;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Infrastructure\Fields;
use Lares\Training\Model\Athlete;
use Lares\Training\Model\Athlete\Metric;
use Lares\Training\Model\Athlete\Threshold;
use Lares\Training\Model\Athlete\Zone;
use Lares\Training\Model\Athlete\Zones;
use Psl\Type;

// The old platform's `athlete.json`.
final readonly class AthleteFile
{
    public static function read(Fields $file, Person\Id $person): Athlete
    {
        $file->ignore('$schema');
        // The person has a name already.
        $file->ignore('name');

        $athlete = new Athlete($person);

        foreach ($file->objects('thresholds', self::threshold(...)) as $threshold) {
            $athlete->measure($threshold);
        }

        $athlete->divideInto(
            $file->object(
                'zones',
                static fn(Fields $zones): Zones => new Zones(
                    $zones->objects('swim', self::zone(...)),
                    $zones->objects('bike', self::zone(...)),
                    $zones->objects('run', self::zone(...)),
                    $zones->objects('hrBike', self::zone(...)),
                    $zones->objects('hrRun', self::zone(...)),
                ),
            ) ?? new Zones(),
        );

        return $athlete;
    }

    private static function threshold(Fields $threshold): Threshold
    {
        return new Threshold(
            $threshold->take('metric', Type\backed_enum(Metric::class)),
            $threshold->take('value', Type\float()),
            $threshold->made('date', Day::fromString(...)),
            $threshold->text('how'),
        );
    }

    private static function zone(Fields $zone): Zone
    {
        return new Zone(
            $zone->take('zone', Type\non_empty_string()),
            $zone->text('name'),
            $zone->number('min'),
            $zone->number('max'),
        );
    }
}
