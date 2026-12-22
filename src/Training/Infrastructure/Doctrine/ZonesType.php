<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Doctrine;

use Lares\Training\Model\Athlete\Zone;
use Lares\Training\Model\Athlete\Zones;
use Override;
use Psl\Json;
use Psl\Type as PslType;
use Psl\Vec;

// The zones of an athlete.
final class ZonesType extends JsonType
{
    public const string NAME = 'training_zones';

    #[Override]
    protected function write(mixed $value): array
    {
        $zones = PslType\instance_of(Zones::class)->assert($value);

        return [
            'swim' => self::written($zones->swim),
            'bike' => self::written($zones->bike),
            'run' => self::written($zones->run),
            'heartRateBike' => self::written($zones->heartRateBike),
            'heartRateRun' => self::written($zones->heartRateRun),
        ];
    }

    #[Override]
    protected function read(string $json): Zones
    {
        $zones = PslType\vec(PslType\shape([
            'zone' => PslType\non_empty_string(),
            'name' => PslType\string(),
            'min' => PslType\nullable(PslType\float()),
            'max' => PslType\nullable(PslType\float()),
        ]));
        $kept = Json\typed($json, PslType\shape([
            'swim' => $zones,
            'bike' => $zones,
            'run' => $zones,
            'heartRateBike' => $zones,
            'heartRateRun' => $zones,
        ]));

        return new Zones(
            self::zones($kept['swim']),
            self::zones($kept['bike']),
            self::zones($kept['run']),
            self::zones($kept['heartRateBike']),
            self::zones($kept['heartRateRun']),
        );
    }

    /**
     * @param list<Zone> $zones
     *
     * @return list<array<string, null|float|string>>
     */
    private static function written(array $zones): array
    {
        return Vec\map($zones, static fn(Zone $zone): array => [
            'zone' => $zone->zone,
            'name' => $zone->name,
            'min' => $zone->min,
            'max' => $zone->max,
        ]);
    }

    /**
     * @param list<array{zone: non-empty-string, name: string, min: null|float, max: null|float}> $kept
     *
     * @return list<Zone>
     */
    private static function zones(array $kept): array
    {
        return Vec\map(
            $kept,
            static fn(array $zone): Zone => new Zone($zone['zone'], $zone['name'], $zone['min'], $zone['max']),
        );
    }
}
