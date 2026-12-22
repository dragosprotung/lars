<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Doctrine;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Season\Week;
use Lares\Training\Model\Season\Week\Type;
use Override;
use Psl\Json;
use Psl\Type as PslType;
use Psl\Vec;

// What each week of a season is meant to be.
final class WeeksType extends JsonType
{
    public const string NAME = 'training_weeks';

    #[Override]
    protected function write(mixed $value): array
    {
        return Vec\map(PslType\vec(PslType\instance_of(Week::class))->assert($value), static fn(Week $one): array => [
            'start' => $one->start->asString(),
            'type' => $one->type->value,
            'hours' => $one->hours,
            'focus' => $one->focus,
        ]);
    }

    /**
     * @return list<Week>
     */
    #[Override]
    protected function read(string $json): array
    {
        return Vec\map(
            Json\typed(
                $json,
                PslType\vec(PslType\shape([
                    'start' => PslType\string(),
                    'type' => PslType\backed_enum(Type::class),
                    'hours' => PslType\float(),
                    'focus' => PslType\string(),
                ])),
            ),
            static fn(array $one): Week => new Week(
                Day::fromString($one['start']),
                $one['type'],
                $one['hours'],
                $one['focus'],
            ),
        );
    }
}
