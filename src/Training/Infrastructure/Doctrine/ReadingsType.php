<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Doctrine;

use Lares\Training\Model\Garmin\Wellness\BodyBattery;
use Lares\Training\Model\Garmin\Wellness\HeartRateVariability;
use Lares\Training\Model\Garmin\Wellness\Readiness;
use Lares\Training\Model\Garmin\Wellness\Readings;
use Lares\Training\Model\Garmin\Wellness\Sleep;
use Lares\Training\Model\Garmin\Wellness\Status;
use Override;
use Psl\Json;
use Psl\Type as PslType;

// What Garmin says about one day of an athlete.
final class ReadingsType extends JsonType
{
    public const string NAME = 'training_readings';

    #[Override]
    protected function write(mixed $value): array
    {
        $readings = PslType\instance_of(Readings::class)->assert($value);

        return [
            'status' => $readings->status === null
                ? null
                : [
                    'status' => $readings->status->status,
                    'phrase' => $readings->status->phrase,
                    'acuteLoad' => $readings->status->acuteLoad,
                    'chronicLoad' => $readings->status->chronicLoad,
                    'loadRatio' => $readings->status->loadRatio,
                ],
            'readiness' => $readings->readiness === null
                ? null
                : [
                    'score' => $readings->readiness->score,
                    'level' => $readings->readiness->level,
                    'feedback' => $readings->readiness->feedback,
                    'recoveryHours' => $readings->readiness->recoveryHours,
                ],
            'bodyBattery' => $readings->bodyBattery === null
                ? null
                : [
                    'current' => $readings->bodyBattery->current,
                    'high' => $readings->bodyBattery->high,
                    'low' => $readings->bodyBattery->low,
                    'charged' => $readings->bodyBattery->charged,
                    'drained' => $readings->bodyBattery->drained,
                ],
            'heartRateVariability' => $readings->heartRateVariability === null
                ? null
                : [
                    'lastNight' => $readings->heartRateVariability->lastNight,
                    'weekly' => $readings->heartRateVariability->weekly,
                    'status' => $readings->heartRateVariability->status,
                    'usualLow' => $readings->heartRateVariability->usualLow,
                    'usualHigh' => $readings->heartRateVariability->usualHigh,
                ],
            'sleep' => $readings->sleep === null
                ? null
                : [
                    'score' => $readings->sleep->score,
                    'quality' => $readings->sleep->quality,
                    'minutes' => $readings->sleep->minutes,
                ],
        ];
    }

    #[Override]
    protected function read(string $json): Readings
    {
        $kept = Json\typed($json, PslType\shape([
            'status' => PslType\nullable(PslType\shape([
                'status' => PslType\string(),
                'phrase' => PslType\string(),
                'acuteLoad' => PslType\nullable(PslType\float()),
                'chronicLoad' => PslType\nullable(PslType\float()),
                'loadRatio' => PslType\string(),
            ])),
            'readiness' => PslType\nullable(PslType\shape([
                'score' => PslType\nullable(PslType\float()),
                'level' => PslType\string(),
                'feedback' => PslType\string(),
                'recoveryHours' => PslType\nullable(PslType\float()),
            ])),
            'bodyBattery' => PslType\nullable(PslType\shape([
                'current' => PslType\nullable(PslType\float()),
                'high' => PslType\nullable(PslType\float()),
                'low' => PslType\nullable(PslType\float()),
                'charged' => PslType\nullable(PslType\float()),
                'drained' => PslType\nullable(PslType\float()),
            ])),
            'heartRateVariability' => PslType\nullable(PslType\shape([
                'lastNight' => PslType\nullable(PslType\float()),
                'weekly' => PslType\nullable(PslType\float()),
                'status' => PslType\string(),
                'usualLow' => PslType\nullable(PslType\float()),
                'usualHigh' => PslType\nullable(PslType\float()),
            ])),
            'sleep' => PslType\nullable(PslType\shape([
                'score' => PslType\nullable(PslType\float()),
                'quality' => PslType\string(),
                'minutes' => PslType\nullable(PslType\float()),
            ])),
        ]));

        return new Readings(
            $kept['status'] === null
                ? null
                : new Status(
                    $kept['status']['status'],
                    $kept['status']['phrase'],
                    $kept['status']['acuteLoad'],
                    $kept['status']['chronicLoad'],
                    $kept['status']['loadRatio'],
                ),
            $kept['readiness'] === null
                ? null
                : new Readiness(
                    $kept['readiness']['score'],
                    $kept['readiness']['level'],
                    $kept['readiness']['feedback'],
                    $kept['readiness']['recoveryHours'],
                ),
            $kept['bodyBattery'] === null
                ? null
                : new BodyBattery(
                    $kept['bodyBattery']['current'],
                    $kept['bodyBattery']['high'],
                    $kept['bodyBattery']['low'],
                    $kept['bodyBattery']['charged'],
                    $kept['bodyBattery']['drained'],
                ),
            $kept['heartRateVariability'] === null
                ? null
                : new HeartRateVariability(
                    $kept['heartRateVariability']['lastNight'],
                    $kept['heartRateVariability']['weekly'],
                    $kept['heartRateVariability']['status'],
                    $kept['heartRateVariability']['usualLow'],
                    $kept['heartRateVariability']['usualHigh'],
                ),
            $kept['sleep'] === null
                ? null
                : new Sleep($kept['sleep']['score'], $kept['sleep']['quality'], $kept['sleep']['minutes']),
        );
    }
}
