<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Doctrine;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Season\Batch;
use Lares\Training\Model\Season\Batch\Status;
use Lares\Training\Model\Season\Span;
use Override;
use Psl\Json;
use Psl\Type as PslType;
use Psl\Vec;

// The batches of a season.
final class BatchesType extends JsonType
{
    public const string NAME = 'training_batches';

    #[Override]
    protected function write(mixed $value): array
    {
        return Vec\map(PslType\vec(PslType\instance_of(Batch::class))->assert($value), static fn(Batch $one): array => [
            'name' => $one->name,
            'start' => $one->span->start->asString(),
            'end' => $one->span->end->asString(),
            'status' => $one->status->value,
            'revised' => $one->revised?->asString(),
            'notes' => $one->notes,
        ]);
    }

    /**
     * @return list<Batch>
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
                    'status' => PslType\backed_enum(Status::class),
                    'revised' => PslType\nullable(PslType\string()),
                    'notes' => PslType\string(),
                ])),
            ),
            static fn(array $one): Batch => new Batch(
                $one['name'],
                new Span(Day::fromString($one['start']), Day::fromString($one['end'])),
                $one['status'],
                $one['revised'] === null ? null : Day::fromString($one['revised']),
                $one['notes'],
            ),
        );
    }
}
