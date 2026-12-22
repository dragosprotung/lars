<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Model\Garmin\WeighIn;
use Lares\Training\Model\Garmin\Wellness;
use Lares\Training\Projection\Health;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Psl\Vec;

#[McpTool(
    name: 'health_list',
    description: 'What Garmin says of the athlete\'s body, day by day: training status and load, readiness, body battery, heart rate variability, sleep, and the weight. Without days it is the last two weeks.',
    annotations: new ToolAnnotations(readOnlyHint: true),
)]
final readonly class HealthList
{
    public function __construct(
        private Training $training,
        private Health $health,
    ) {}

    /**
     * @param null|string $from As 2026-12-21.
     * @param null|string $until The last day, as 2026-12-27.
     *
     * @return array<string, mixed>
     */
    public function __invoke(?string $from = null, ?string $until = null): array
    {
        $athlete = $this->training->athlete()->person();
        $given = new Given(['from' => $from, 'until' => $until]);
        $last = $given->day('until') ?? $this->training->today();
        $first = $given->day('from') ?? $last->plusDays(-13);

        return [
            'from' => $first->asString(),
            'until' => $last->asString(),
            'days' => Vec\map($this->health->daysBetween($athlete, $first, $last), self::day(...)),
            'weight' => Vec\map(
                $this->health->weighInsBetween($athlete, $first, $last),
                static fn(WeighIn $weighIn): array => Written::filled([
                    'day' => $weighIn->day()->asString(),
                    'kg' => $weighIn->kg(),
                    'bodyFat' => $weighIn->bodyFat(),
                ]),
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function day(Wellness $wellness): array
    {
        $readings = $wellness->readings();
        $battery = $readings->bodyBattery;
        $variability = $readings->heartRateVariability;

        return Written::filled([
            'day' => $wellness->day()->asString(),
            'status' => Written::filled([
                'status' => $readings->status?->status,
                'phrase' => $readings->status?->phrase,
                'acuteLoad' => $readings->status?->acuteLoad,
                'chronicLoad' => $readings->status?->chronicLoad,
                'loadRatio' => $readings->status?->loadRatio,
            ]),
            'readiness' => Written::filled([
                'score' => $readings->readiness?->score,
                'level' => $readings->readiness?->level,
                'feedback' => $readings->readiness?->feedback,
                'recoveryHours' => $readings->readiness?->recoveryHours,
            ]),
            'bodyBattery' => Written::filled([
                'current' => $battery?->current,
                'high' => $battery?->high,
                'low' => $battery?->low,
                'charged' => $battery?->charged,
                'drained' => $battery?->drained,
            ]),
            'heartRateVariability' => Written::filled([
                'lastNight' => $variability?->lastNight,
                'weekly' => $variability?->weekly,
                'status' => $variability?->status,
                'usualLow' => $variability?->usualLow,
                'usualHigh' => $variability?->usualHigh,
            ]),
            'sleep' => Written::filled([
                'score' => $readings->sleep?->score,
                'quality' => $readings->sleep?->quality,
                'minutes' => $readings->sleep?->minutes,
            ]),
        ]);
    }
}
