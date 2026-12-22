<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Doctrine;

use Lares\Training\Model\Garmin\Workout\End;
use Lares\Training\Model\Garmin\Workout\Exercise;
use Lares\Training\Model\Garmin\Workout\Repeat;
use Lares\Training\Model\Garmin\Workout\Step;
use Lares\Training\Model\Garmin\Workout\Swim;
use Lares\Training\Model\Garmin\Workout\Target;
use Override;
use Psl\Json;
use Psl\Type as PslType;
use Psl\Vec;

// The steps of a workout. A step that repeats holds steps of its own.
final class StepsType extends JsonType
{
    public const string NAME = 'training_steps';

    #[Override]
    protected function write(mixed $value): array
    {
        return self::written(PslType\vec(PslType\instance_of(Step::class))->assert($value));
    }

    /**
     * @return list<Step>
     */
    #[Override]
    protected function read(string $json): array
    {
        return self::steps(Json\decode($json));
    }

    /**
     * @param list<Step> $steps
     *
     * @return list<array<string, mixed>>
     */
    private static function written(array $steps): array
    {
        return Vec\map($steps, static fn(Step $step): array => [
            'type' => $step->type,
            'description' => $step->description,
            'end' => $step->end === null ? null : ['kind' => $step->end->kind, 'value' => $step->end->value],
            'exercise' => $step->exercise === null
                ? null
                : [
                    'name' => $step->exercise->name,
                    'category' => $step->exercise->category,
                    'weightKg' => $step->exercise->weightKg,
                ],
            'swim' => $step->swim === null
                ? null
                : [
                    'stroke' => $step->swim->stroke,
                    'equipment' => $step->swim->equipment,
                    'intensity' => $step->swim->intensity,
                ],
            'target' => self::writtenTarget($step->target),
            'second' => self::writtenTarget($step->second),
            'repeat' => $step->repeat === null
                ? null
                : [
                    'times' => $step->repeat->times,
                    'steps' => self::written($step->repeat->steps),
                    'skipLastRest' => $step->repeat->skipLastRest,
                ],
        ]);
    }

    /**
     * @return null|array<string, null|float|string>
     */
    private static function writtenTarget(?Target $target): ?array
    {
        return (
            $target === null
                ? null
                : ['kind' => $target->kind, 'low' => $target->low, 'high' => $target->high, 'zone' => $target->zone]
        );
    }

    /**
     * @return list<Step>
     */
    private static function steps(mixed $kept): array
    {
        $target = PslType\nullable(PslType\shape([
            'kind' => PslType\string(),
            'low' => PslType\nullable(PslType\float()),
            'high' => PslType\nullable(PslType\float()),
            'zone' => PslType\nullable(PslType\float()),
        ]));
        $steps = PslType\vec(PslType\shape([
            'type' => PslType\string(),
            'description' => PslType\string(),
            'end' => PslType\nullable(PslType\shape([
                'kind' => PslType\string(),
                'value' => PslType\nullable(PslType\float()),
            ])),
            'exercise' => PslType\nullable(PslType\shape([
                'name' => PslType\string(),
                'category' => PslType\string(),
                'weightKg' => PslType\nullable(PslType\float()),
            ])),
            'swim' => PslType\nullable(PslType\shape([
                'stroke' => PslType\string(),
                'equipment' => PslType\string(),
                'intensity' => PslType\nullable(PslType\float()),
            ])),
            'target' => $target,
            'second' => $target,
            'repeat' => PslType\nullable(PslType\shape([
                'times' => PslType\positive_int(),
                'steps' => PslType\mixed(),
                'skipLastRest' => PslType\bool(),
            ])),
        ]));

        return Vec\map(
            $steps->coerce($kept),
            static fn(array $step): Step => new Step(
                $step['type'],
                $step['description'],
                $step['end'] === null ? null : new End($step['end']['kind'], $step['end']['value']),
                $step['exercise'] === null
                    ? null
                    : new Exercise(
                        $step['exercise']['name'],
                        $step['exercise']['category'],
                        $step['exercise']['weightKg'],
                    ),
                $step['swim'] === null
                    ? null
                    : new Swim($step['swim']['stroke'], $step['swim']['equipment'], $step['swim']['intensity']),
                self::target($step['target']),
                self::target($step['second']),
                $step['repeat'] === null
                    ? null
                    : new Repeat(
                        $step['repeat']['times'],
                        self::steps($step['repeat']['steps']),
                        $step['repeat']['skipLastRest'],
                    ),
            ),
        );
    }

    /**
     * @param null|array{kind: string, low: null|float, high: null|float, zone: null|float} $kept
     */
    private static function target(?array $kept): ?Target
    {
        return $kept === null ? null : new Target($kept['kind'], $kept['low'], $kept['high'], $kept['zone']);
    }
}
