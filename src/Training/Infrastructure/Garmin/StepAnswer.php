<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Garmin;

use Lares\Training\Model\Garmin\Workout\End;
use Lares\Training\Model\Garmin\Workout\Exercise;
use Lares\Training\Model\Garmin\Workout\Repeat;
use Lares\Training\Model\Garmin\Workout\Step;
use Lares\Training\Model\Garmin\Workout\Swim;
use Lares\Training\Model\Garmin\Workout\Target;
use Psl\Math;
use Psl\Type;
use Psl\Vec;

// A step of a workout as Garmin itself has it. One that repeats holds its own steps.
final readonly class StepAnswer
{
    private const string NO_TARGET = 'no.target';
    private const float KILOGRAMS_IN_A_POUND = 0.453_592_37;

    /**
     * @param array<string, mixed> $step
     */
    public static function read(array $step): Step
    {
        $key = static fn(string $name): Type\TypeInterface => Type\nullish(Type\shape([
            $name => Type\nullish(Type\string()),
        ], allowUnknownFields: true));
        $kept = Type\shape([
            'type' => Type\nullish(Type\string()),
            'stepType' => $key('stepTypeKey'),
            'description' => Type\nullish(Type\string()),
            'endCondition' => $key('conditionTypeKey'),
            'endConditionValue' => Type\nullish(Type\float()),
            'exerciseName' => Type\nullish(Type\string()),
            'category' => Type\nullish(Type\string()),
            'weightValue' => Type\nullish(Type\float()),
            'weightUnit' => $key('unitKey'),
            'strokeType' => $key('strokeTypeKey'),
            'equipmentType' => $key('equipmentTypeKey'),
            'targetType' => $key('workoutTargetTypeKey'),
            'targetValueOne' => Type\nullish(Type\float()),
            'targetValueTwo' => Type\nullish(Type\float()),
            'zoneNumber' => Type\nullish(Type\float()),
            'secondaryTargetType' => $key('workoutTargetTypeKey'),
            'secondaryTargetValueOne' => Type\nullish(Type\float()),
            'secondaryTargetValueTwo' => Type\nullish(Type\float()),
            'secondaryZoneNumber' => Type\nullish(Type\float()),
            'numberOfIterations' => Type\nullish(Type\int()),
            'skipLastRestStep' => Type\nullish(Type\bool()),
            'workoutSteps' => Type\nullish(Type\vec(Type\dict(Type\string(), Type\mixed()))),
        ], allowUnknownFields: true)->coerce($step);

        if ($kept['type'] === 'RepeatGroupDTO') {
            return new Step(
                'repeat',
                $kept['description'] ?? '',
                repeat: new Repeat(
                    Math\maxva(1, $kept['numberOfIterations'] ?? 1),
                    Vec\map($kept['workoutSteps'] ?? [], self::read(...)),
                    $kept['skipLastRestStep'] ?? false,
                ),
            );
        }

        $end = $kept['endCondition']['conditionTypeKey'] ?? null;
        $second = $kept['secondaryTargetType']['workoutTargetTypeKey'] ?? null;
        // Garmin puts how hard a swim is into the place of a second target.
        $intensity = $second === 'swim.instruction' ? $kept['secondaryTargetValueOne'] : null;

        return new Step(
            $kept['stepType']['stepTypeKey'] ?? 'other',
            $kept['description'] ?? '',
            $end === null ? null : new End($end, $end === 'lap.button' ? null : $kept['endConditionValue']),
            self::exercise(
                $kept['exerciseName'],
                $kept['category'],
                $kept['weightValue'],
                $kept['weightUnit']['unitKey'] ?? null,
            ),
            self::swim(
                $kept['strokeType']['strokeTypeKey'] ?? null,
                $kept['equipmentType']['equipmentTypeKey'] ?? null,
                $intensity,
            ),
            self::target(
                $kept['targetType']['workoutTargetTypeKey'] ?? null,
                $kept['targetValueOne'],
                $kept['targetValueTwo'],
                $kept['zoneNumber'],
            ),
            $intensity !== null
                ? null
                : self::target(
                    $second,
                    $kept['secondaryTargetValueOne'],
                    $kept['secondaryTargetValueTwo'],
                    $kept['secondaryZoneNumber'],
                ),
        );
    }

    private static function exercise(?string $name, ?string $category, ?float $weight, ?string $unit): ?Exercise
    {
        return $name === null && $category === null && $weight === null
            ? null
            : new Exercise(
                $name ?? '',
                $category ?? '',
                $weight === null
                    ? null
                    : Math\round($weight * ($unit === 'pound' ? self::KILOGRAMS_IN_A_POUND : 1.0), precision: 1),
            );
    }

    private static function swim(?string $stroke, ?string $equipment, ?float $intensity): ?Swim
    {
        return $stroke === null && $equipment === null && $intensity === null
            ? null
            : new Swim($stroke ?? '', $equipment ?? '', $intensity);
    }

    private static function target(?string $kind, ?float $low, ?float $high, ?float $zone): ?Target
    {
        return $kind === null || $kind === self::NO_TARGET ? null : new Target($kind, $low, $high, $zone);
    }
}
