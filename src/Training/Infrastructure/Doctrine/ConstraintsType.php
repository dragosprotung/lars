<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Doctrine;

use Lares\Training\Model\Season\Constraints;
use Override;
use Psl\Json;
use Psl\Type as PslType;

// What a season has to fit into.
final class ConstraintsType extends JsonType
{
    public const string NAME = 'training_constraints';

    #[Override]
    protected function write(mixed $value): array
    {
        $constraints = PslType\instance_of(Constraints::class)->assert($value);

        return [
            'hoursPerWeek' => $constraints->hoursPerWeek,
            'maxHoursPerWeek' => $constraints->maxHoursPerWeek,
            'fixedDays' => $constraints->fixedDays,
            'limiters' => $constraints->limiters,
            'notes' => $constraints->notes,
        ];
    }

    #[Override]
    protected function read(string $json): Constraints
    {
        $kept = Json\typed($json, PslType\shape([
            'hoursPerWeek' => PslType\nullable(PslType\float()),
            'maxHoursPerWeek' => PslType\nullable(PslType\float()),
            'fixedDays' => PslType\vec(PslType\string()),
            'limiters' => PslType\vec(PslType\string()),
            'notes' => PslType\vec(PslType\string()),
        ]));

        return new Constraints(
            $kept['hoursPerWeek'],
            $kept['maxHoursPerWeek'],
            $kept['fixedDays'],
            $kept['limiters'],
            $kept['notes'],
        );
    }
}
