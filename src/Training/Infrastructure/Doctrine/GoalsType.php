<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Doctrine;

use Lares\Training\Model\Race;
use Lares\Training\Model\Season\Goal;
use Override;
use Psl\Json;
use Psl\Type as PslType;
use Psl\Vec;

// What a season aims for.
final class GoalsType extends JsonType
{
    public const string NAME = 'training_goals';

    #[Override]
    protected function write(mixed $value): array
    {
        return Vec\map(PslType\vec(PslType\instance_of(Goal::class))->assert($value), static fn(Goal $one): array => [
            'goal' => $one->goal,
            'metric' => $one->metric,
            'race' => $one->race?->asString(),
        ]);
    }

    /**
     * @return list<Goal>
     */
    #[Override]
    protected function read(string $json): array
    {
        return Vec\map(
            Json\typed(
                $json,
                PslType\vec(PslType\shape([
                    'goal' => PslType\non_empty_string(),
                    'metric' => PslType\string(),
                    'race' => PslType\nullable(PslType\string()),
                ])),
            ),
            static fn(array $one): Goal => new Goal(
                $one['goal'],
                $one['metric'],
                $one['race'] === null ? null : Race\Id::fromString($one['race']),
            ),
        );
    }
}
