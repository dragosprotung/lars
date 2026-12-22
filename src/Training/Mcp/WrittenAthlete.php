<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Model\Athlete;
use Lares\Training\Model\Athlete\Threshold;
use Lares\Training\Model\Athlete\Zone;
use Lares\Training\Model\Garmin\Sync;
use Psl\Dict;
use Psl\Vec;

// What was measured of an athlete, and how the copying of their Garmin stands.
final readonly class WrittenAthlete
{
    /**
     * @return array{thresholds: list<array<string, mixed>>, zones: array<string, mixed>}
     */
    public static function measured(Athlete $athlete): array
    {
        $zones = $athlete->zones();
        $written = static fn(array $list): array => Vec\map($list, static fn(Zone $zone): array => Written::filled([
            'zone' => $zone->zone,
            'name' => $zone->name,
            'min' => $zone->min,
            'max' => $zone->max,
        ]));

        return [
            'thresholds' => Vec\map($athlete->thresholds(), static fn(Threshold $threshold): array => Written::filled([
                'metric' => $threshold->metric->value,
                'value' => $threshold->value,
                'day' => $threshold->day->asString(),
                'how' => $threshold->how,
                'holds' => $athlete->current($threshold->metric) === $threshold,
            ])),
            'zones' => [
                'swim' => $written($zones->swim),
                'bike' => $written($zones->bike),
                'run' => $written($zones->run),
                'heartRateBike' => $written($zones->heartRateBike),
                'heartRateRun' => $written($zones->heartRateRun),
            ],
        ];
    }

    /**
     * @param array<string, Sync> $syncs
     *
     * @return array<string, array<string, mixed>> How each part of Garmin was last copied.
     */
    public static function syncs(array $syncs): array
    {
        return Dict\map($syncs, static function (Sync $sync): array {
            $copied = $sync->doneAt();

            return Written::filled([
                'copiedAt' => $copied === null ? 'never' : Written::moment($copied),
                'trouble' => $sync->trouble(),
                'detail' => $sync->detail(),
            ]);
        });
    }
}
