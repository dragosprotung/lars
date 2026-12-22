<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Garmin;

use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Workout;
use Lares\Training\Model\Garmin\Workout\Content;
use Psl\Json;
use Psl\Type;
use Psl\Vec;

final readonly class WorkoutAnswers
{
    /**
     * @return list<int>
     */
    public static function ids(string $answer): array
    {
        return Vec\map(
            Json\typed($answer, Type\shape([
                'workouts' => Type\vec(Type\shape(['id' => Type\int()], allowUnknownFields: true)),
            ], allowUnknownFields: true))['workouts'],
            static fn(array $one): int => $one['id'],
        );
    }

    // As Garmin itself has it.
    public static function workout(string $answer, Person\Id $athlete): Workout
    {
        $kept = Json\typed($answer, Type\shape([
            'workoutId' => Type\int(),
            'workoutName' => Type\nullish(Type\string()),
            'description' => Type\nullish(Type\string()),
            'updatedDate' => Type\nullish(Type\string()),
            'createdDate' => Type\nullish(Type\string()),
            'sportType' => Type\shape(['sportTypeKey' => Type\string()], allowUnknownFields: true),
            'estimatedDistanceInMeters' => Type\nullish(Type\float()),
            'estimatedDurationInSecs' => Type\nullish(Type\float()),
            'poolLength' => Type\nullish(Type\float()),
            'workoutSegments' => Type\vec(Type\shape([
                'workoutSteps' => Type\vec(Type\dict(Type\string(), Type\mixed())),
            ], allowUnknownFields: true)),
        ], allowUnknownFields: true));

        return new Workout(
            $kept['workoutId'],
            $athlete,
            new Content(
                $kept['workoutName'] ?? 'Workout ' . $kept['workoutId'],
                $kept['sportType']['sportTypeKey'],
                $kept['updatedDate'] ?? $kept['createdDate'] ?? '',
                Vec\flat_map($kept['workoutSegments'], static fn(array $segment): array => Vec\map(
                    $segment['workoutSteps'],
                    StepAnswer::read(...),
                )),
                $kept['description'] ?? '',
                self::some($kept['estimatedDistanceInMeters']),
                self::some($kept['estimatedDurationInSecs']),
                self::some($kept['poolLength']),
            ),
        );
    }

    private static function some(?float $number): ?float
    {
        return $number === 0.0 ? null : $number;
    }
}
