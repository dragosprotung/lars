<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Garmin;

use Lares\Training\Model\Garmin\Wellness\BodyBattery;
use Lares\Training\Model\Garmin\Wellness\HeartRateVariability;
use Lares\Training\Model\Garmin\Wellness\Readiness;
use Lares\Training\Model\Garmin\Wellness\Readings;
use Lares\Training\Model\Garmin\Wellness\Sleep;
use Lares\Training\Model\Garmin\Wellness\Status;
use Psl\Iter;
use Psl\Json;
use Psl\Math;
use Psl\Type;
use Psl\Vec;

// The five answers a day of wellness is put together from. A person without the device for one of them has none of it.
final readonly class WellnessAnswers
{
    public static function readings(
        ?Status $status,
        ?Readiness $readiness,
        ?BodyBattery $bodyBattery,
        ?HeartRateVariability $heartRateVariability,
        ?Sleep $sleep,
    ): Readings {
        return new Readings($status, $readiness, $bodyBattery, $heartRateVariability, $sleep);
    }

    public static function status(string $answer): ?Status
    {
        $kept = Json\typed($answer, Type\shape([
            'training_status_feedback' => Type\nullish(Type\string()),
            'acute_load' => Type\nullish(Type\float()),
            'chronic_load' => Type\nullish(Type\float()),
            'acwr_status' => Type\nullish(Type\string()),
        ], allowUnknownFields: true));

        return $kept['training_status_feedback'] === null
            ? null
            : new Status(
                Label::of($kept['training_status_feedback']),
                $kept['training_status_feedback'],
                $kept['acute_load'],
                $kept['chronic_load'],
                Label::of($kept['acwr_status']),
            );
    }

    // Garmin measures it a few times a day: the latest one holds.
    public static function readiness(string $answer): ?Readiness
    {
        $measured = Vec\filter(
            Json\typed(
                $answer,
                Type\vec(Type\shape([
                    'timestamp' => Type\nullish(Type\string()),
                    'score' => Type\nullish(Type\float()),
                    'level' => Type\nullish(Type\string()),
                    'feedback' => Type\nullish(Type\string()),
                    'recovery_time_hours' => Type\nullish(Type\float()),
                ], allowUnknownFields: true)),
            ),
            static fn(array $one): bool => $one['score'] !== null,
        );
        $latest = Iter\last(Vec\sort(
            $measured,
            static fn(array $one, array $other): int => ($one['timestamp'] ?? '') <=> ($other['timestamp'] ?? ''),
        ));

        return $latest === null
            ? null
            : new Readiness(
                $latest['score'],
                Label::of($latest['level']),
                Label::of($latest['feedback']),
                self::rounded($latest['recovery_time_hours']),
            );
    }

    public static function bodyBattery(string $answer): ?BodyBattery
    {
        $kept = Json\typed($answer, Type\shape([
            'body_battery_current' => Type\nullish(Type\float()),
            'body_battery_highest' => Type\nullish(Type\float()),
            'body_battery_lowest' => Type\nullish(Type\float()),
            'body_battery_charged' => Type\nullish(Type\float()),
            'body_battery_drained' => Type\nullish(Type\float()),
        ], allowUnknownFields: true));

        return $kept['body_battery_current'] === null
            ? null
            : new BodyBattery(
                $kept['body_battery_current'],
                $kept['body_battery_highest'],
                $kept['body_battery_lowest'],
                $kept['body_battery_charged'],
                $kept['body_battery_drained'],
            );
    }

    public static function heartRateVariability(string $answer): ?HeartRateVariability
    {
        $kept = Json\typed($answer, Type\shape([
            'last_night_avg_hrv_ms' => Type\nullish(Type\float()),
            'weekly_avg_hrv_ms' => Type\nullish(Type\float()),
            'status' => Type\nullish(Type\string()),
            'baseline_balanced_low_ms' => Type\nullish(Type\float()),
            'baseline_balanced_upper_ms' => Type\nullish(Type\float()),
        ], allowUnknownFields: true));

        return $kept['last_night_avg_hrv_ms'] === null && $kept['weekly_avg_hrv_ms'] === null
            ? null
            : new HeartRateVariability(
                $kept['last_night_avg_hrv_ms'],
                $kept['weekly_avg_hrv_ms'],
                Label::of($kept['status']),
                $kept['baseline_balanced_low_ms'],
                $kept['baseline_balanced_upper_ms'],
            );
    }

    public static function sleep(string $answer): ?Sleep
    {
        $kept = Json\typed($answer, Type\shape([
            'sleep_score' => Type\nullish(Type\float()),
            'sleep_score_qualifier' => Type\nullish(Type\string()),
            'sleep_seconds' => Type\nullish(Type\float()),
        ], allowUnknownFields: true));
        $seconds = $kept['sleep_seconds'];

        return $kept['sleep_score'] === null && ($seconds === null || $seconds === 0.0)
            ? null
            : new Sleep(
                $kept['sleep_score'],
                Label::of($kept['sleep_score_qualifier']),
                self::rounded($seconds === null ? null : $seconds / 60),
            );
    }

    private static function rounded(?float $number): ?float
    {
        return $number === null ? null : Math\round($number);
    }
}
