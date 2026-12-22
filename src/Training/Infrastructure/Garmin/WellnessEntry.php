<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Garmin;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Infrastructure\Fields;
use Lares\Training\Model\Garmin\Wellness;
use Lares\Training\Model\Garmin\Wellness\BodyBattery;
use Lares\Training\Model\Garmin\Wellness\HeartRateVariability;
use Lares\Training\Model\Garmin\Wellness\Readiness;
use Lares\Training\Model\Garmin\Wellness\Readings;
use Lares\Training\Model\Garmin\Wellness\Sleep;
use Lares\Training\Model\Garmin\Wellness\Status;
use Psl\DateTime\FormatPattern;
use Psl\DateTime\Timestamp;

// One day of an athlete as the bridge to Garmin writes it.
final readonly class WellnessEntry
{
    public static function read(Fields $entry, Person\Id $athlete): Wellness
    {
        return new Wellness(
            $athlete,
            $entry->made('date', Day::fromString(...)),
            new Readings(
                $entry->object(
                    'trainingStatus',
                    static fn(Fields $status): Status => new Status(
                        $status->text('status'),
                        $status->text('phrase'),
                        $status->number('acuteLoad'),
                        $status->number('chronicLoad'),
                        $status->text('loadRatio'),
                    ),
                ),
                $entry->object(
                    'trainingReadiness',
                    static fn(Fields $readiness): Readiness => new Readiness(
                        $readiness->number('score'),
                        $readiness->text('level'),
                        $readiness->text('feedback'),
                        $readiness->number('recoveryHours'),
                    ),
                ),
                $entry->object(
                    'bodyBattery',
                    static fn(Fields $battery): BodyBattery => new BodyBattery(
                        $battery->number('current'),
                        $battery->number('high'),
                        $battery->number('low'),
                        $battery->number('charged'),
                        $battery->number('drained'),
                    ),
                ),
                $entry->object(
                    'hrv',
                    static fn(Fields $hrv): HeartRateVariability => new HeartRateVariability(
                        $hrv->number('lastNightAvg'),
                        $hrv->number('weeklyAvg'),
                        $hrv->text('status'),
                        $hrv->number('baselineLow'),
                        $hrv->number('baselineHigh'),
                    ),
                ),
                $entry->object(
                    'sleep',
                    static fn(Fields $sleep): Sleep => new Sleep(
                        $sleep->number('score'),
                        $sleep->text('quality'),
                        $sleep->number('durationMin'),
                    ),
                ),
            ),
            $entry->made('fetchedAt', static fn(string $moment): Timestamp => Timestamp::parse(
                $moment,
                FormatPattern::Rfc3339WithoutMicroseconds,
            )),
        );
    }
}
