<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Garmin;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\WeighIn;
use Psl\Json;
use Psl\Math;
use Psl\Str;
use Psl\Type;
use Psl\Vec;

final readonly class WeighInAnswer
{
    /**
     * @return list<WeighIn> The last one of each day.
     */
    public static function read(string $answer, Person\Id $athlete): array
    {
        $kept = Json\typed($answer, Type\shape(['measurements' => Type\vec(Type\shape([
            'date' => Type\string(),
            'weight_grams' => Type\nullish(Type\float()),
            'body_fat_percent' => Type\nullish(Type\float()),
            'source_type' => Type\nullish(Type\string()),
            'timestamp_gmt' => Type\nullish(Type\float()),
        ], allowUnknownFields: true))], allowUnknownFields: true));
        $ofTheDay = [];

        foreach (Vec\sort(
            $kept['measurements'],
            static fn(array $one, array $other): int => (
                ($one['timestamp_gmt'] ?? 0.0) <=> ($other['timestamp_gmt'] ?? 0.0)
            ),
        ) as $one) {
            if ($one['weight_grams'] === null) {
                continue;
            }

            $ofTheDay[$one['date']] = new WeighIn(
                $athlete,
                Day::fromString($one['date']),
                Math\round($one['weight_grams'] / 1000, precision: 1),
                $one['body_fat_percent'] === null ? null : Math\round($one['body_fat_percent'], precision: 1),
                Str\lowercase($one['source_type'] ?? ''),
            );
        }

        return Vec\values($ofTheDay);
    }
}
