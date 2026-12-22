<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Garmin;

use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Activity;
use Lares\Training\Model\Garmin\Activity\Effort;
use Lares\Training\Model\Garmin\Activity\Kind;
use Lares\Training\Model\Sport;
use Psl\Json;
use Psl\Math;
use Psl\Str;
use Psl\Type;

final readonly class ActivityAnswers
{
    /**
     * @return array{activities: list<array{id: int, name: null|string, type: null|string, event_type: null|string, start_time: string, distance_meters: null|float, duration_seconds: null|float, avg_hr_bpm: null|float, ...}>, has_more: bool, ...}
     */
    public static function listed(string $answer): array
    {
        return Json\typed($answer, Type\shape([
            'activities' => Type\vec(Type\shape([
                'id' => Type\int(),
                'name' => Type\nullish(Type\string()),
                'type' => Type\nullish(Type\string()),
                'event_type' => Type\nullish(Type\string()),
                'start_time' => Type\string(),
                'distance_meters' => Type\nullish(Type\float()),
                'duration_seconds' => Type\nullish(Type\float()),
                'avg_hr_bpm' => Type\nullish(Type\float()),
            ], allowUnknownFields: true)),
            'has_more' => Type\bool(),
        ], allowUnknownFields: true));
    }

    public static function load(string $answer): ?float
    {
        return Json\typed($answer, Type\shape([
            'training_load' => Type\nullish(Type\float()),
        ], allowUnknownFields: true))['training_load'];
    }

    /**
     * @param array{id: int, name: null|string, type: null|string, event_type: null|string, start_time: string, distance_meters: null|float, duration_seconds: null|float, avg_hr_bpm: null|float, ...} $one As `listed()` has it.
     */
    public static function activity(array $one, ?float $load, Person\Id $athlete): Activity
    {
        // On the clocks where it took place: 2026-12-21 19:35:00.
        $start = $one['start_time'];
        $type = $one['type'] ?? 'other';
        [$metres, $heartRate] = [$one['distance_meters'], $one['avg_hr_bpm']];

        return new Activity(
            $one['id'],
            $athlete,
            Day::fromString(Str\slice($start, offset: 0, length: 10)),
            ClockTime::fromString(Str\slice($start, offset: 11, length: 5)),
            new Kind($type, self::sport($type), $one['name'] ?? '', $one['event_type'] === 'race'),
            new Effort(
                Math\round(($one['duration_seconds'] ?? 0.0) / 60, precision: 1),
                $metres === null || $metres === 0.0 ? null : Math\round($metres / 1000, precision: 2),
                $heartRate === null || $heartRate === 0.0 ? null : (int) Math\round($heartRate),
                $load === null || $load === 0.0 ? null : Math\round($load, precision: 1),
            ),
        );
    }

    // A multisport activity is none of these: its legs count, and it would count them twice.
    private static function sport(string $type): Sport
    {
        return match ($type) {
            'lap_swimming', 'open_water_swimming', 'swimming' => Sport::Swim,
            'cycling',
            'road_biking',
            'virtual_ride',
            'indoor_cycling',
            'gravel_cycling',
            'mountain_biking',
            'track_cycling',
            'cyclocross',
            'e_bike_fitness',
            'bmx',
                => Sport::Bike,
            'running',
            'trail_running',
            'treadmill_running',
            'track_running',
            'indoor_running',
            'virtual_run',
            'ultra_run',
            'street_running',
                => Sport::Run,
            'strength_training' => Sport::Strength,
            'yoga', 'pilates', 'mobility', 'stretching', 'breathwork' => Sport::Mobility,
            default => Sport::Other,
        };
    }
}
