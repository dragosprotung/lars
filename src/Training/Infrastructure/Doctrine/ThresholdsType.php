<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Doctrine;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Athlete\Metric;
use Lares\Training\Model\Athlete\Threshold;
use Override;
use Psl\Json;
use Psl\Type as PslType;
use Psl\Vec;

// What was measured of an athlete.
final class ThresholdsType extends JsonType
{
    public const string NAME = 'training_thresholds';

    #[Override]
    protected function write(mixed $value): array
    {
        return Vec\map(
            PslType\vec(PslType\instance_of(Threshold::class))->assert($value),
            static fn(Threshold $one): array => [
                'metric' => $one->metric->value,
                'value' => $one->value,
                'day' => $one->day->asString(),
                'how' => $one->how,
            ],
        );
    }

    /**
     * @return list<Threshold>
     */
    #[Override]
    protected function read(string $json): array
    {
        return Vec\map(
            Json\typed(
                $json,
                PslType\vec(PslType\shape([
                    'metric' => PslType\backed_enum(Metric::class),
                    'value' => PslType\float(),
                    'day' => PslType\string(),
                    'how' => PslType\string(),
                ])),
            ),
            static fn(array $one): Threshold => new Threshold(
                $one['metric'],
                $one['value'],
                Day::fromString($one['day']),
                $one['how'],
            ),
        );
    }
}
