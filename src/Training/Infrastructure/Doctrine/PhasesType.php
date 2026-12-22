<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Doctrine;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Season\Phase;
use Lares\Training\Model\Season\Span;
use Lares\Training\Model\Season\Split;
use Override;
use Psl\Json;
use Psl\Type as PslType;
use Psl\Vec;

// The phases of a season.
final class PhasesType extends JsonType
{
    public const string NAME = 'training_phases';

    #[Override]
    protected function write(mixed $value): array
    {
        return Vec\map(PslType\vec(PslType\instance_of(Phase::class))->assert($value), static fn(Phase $one): array => [
            'name' => $one->name,
            'start' => $one->span->start->asString(),
            'end' => $one->span->end->asString(),
            'focus' => $one->focus,
            'split' => [
                'swim' => $one->split->swim,
                'bike' => $one->split->bike,
                'run' => $one->split->run,
                'strength' => $one->split->strength,
            ],
        ]);
    }

    /**
     * @return list<Phase>
     */
    #[Override]
    protected function read(string $json): array
    {
        return Vec\map(
            Json\typed(
                $json,
                PslType\vec(PslType\shape([
                    'name' => PslType\non_empty_string(),
                    'start' => PslType\string(),
                    'end' => PslType\string(),
                    'focus' => PslType\string(),
                    'split' => PslType\shape([
                        'swim' => PslType\nullable(PslType\float()),
                        'bike' => PslType\nullable(PslType\float()),
                        'run' => PslType\nullable(PslType\float()),
                        'strength' => PslType\nullable(PslType\float()),
                    ]),
                ])),
            ),
            static fn(array $one): Phase => new Phase(
                $one['name'],
                new Span(Day::fromString($one['start']), Day::fromString($one['end'])),
                $one['focus'],
                new Split(
                    $one['split']['swim'],
                    $one['split']['bike'],
                    $one['split']['run'],
                    $one['split']['strength'],
                ),
            ),
        );
    }
}
