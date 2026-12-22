<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Garmin;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Infrastructure\Fields;
use Lares\Training\Model\Garmin\Workout;
use Lares\Training\Model\Garmin\Workout\Content;
use Lares\Training\Model\Garmin\Workout\End;
use Lares\Training\Model\Garmin\Workout\Exercise;
use Lares\Training\Model\Garmin\Workout\Repeat;
use Lares\Training\Model\Garmin\Workout\Step;
use Lares\Training\Model\Garmin\Workout\Swim;
use Lares\Training\Model\Garmin\Workout\Target;
use Psl\Type;

// A workout as the bridge to Garmin writes it.
final readonly class WorkoutEntry
{
    public static function read(Fields $entry, Person\Id $athlete): Workout
    {
        $workout = new Workout(
            $entry->take('id', Type\int()),
            $athlete,
            new Content(
                $entry->take('name', Type\string()),
                $entry->take('sport', Type\string()),
                $entry->take('updated', Type\string()),
                $entry->objects('steps', self::step(...)),
                $entry->text('description'),
                $entry->number('distanceM'),
                $entry->number('durationS'),
                $entry->number('poolM'),
            ),
        );
        $removed = $entry->maybeMade('removed', Day::fromString(...));

        if ($removed !== null) {
            $workout->miss($removed);
        }

        return $workout;
    }

    private static function step(Fields $step): Step
    {
        return new Step(
            $step->take('type', Type\string()),
            $step->text('description'),
            self::end($step),
            self::exercise($step),
            self::swim($step),
            self::target($step, 'target', 'zone'),
            self::target($step, 'target2', 'zone2'),
            self::repeat($step),
        );
    }

    private static function end(Fields $step): ?End
    {
        $kind = $step->text('end');
        $value = $step->number('value');

        return $kind === '' && $value === null ? null : new End($kind, $value);
    }

    private static function exercise(Fields $step): ?Exercise
    {
        $exercise = new Exercise($step->text('exercise'), $step->text('category'), $step->number('weightKg'));

        return $exercise->name === '' && $exercise->category === '' && $exercise->weightKg === null ? null : $exercise;
    }

    private static function swim(Fields $step): ?Swim
    {
        $swim = new Swim($step->text('stroke'), $step->text('equipment'), $step->number('intensity'));

        return $swim->stroke === '' && $swim->equipment === '' && $swim->intensity === null ? null : $swim;
    }

    // Without a kind its bounds stay where they are, and so are found to be unknown.
    private static function target(Fields $step, string $name, string $zone): ?Target
    {
        $kind = $step->text($name);

        return $kind === ''
            ? null
            : new Target($kind, $step->number($name . 'Low'), $step->number($name . 'High'), $step->number($zone));
    }

    private static function repeat(Fields $step): ?Repeat
    {
        $times = $step->maybe('count', Type\positive_int());

        return (
            $times === null
                ? null
                : new Repeat(
                    $times,
                    $step->objects('steps', self::step(...)),
                    $step->maybe('skipLastRest', Type\bool()) ?? false,
                )
        );
    }
}
