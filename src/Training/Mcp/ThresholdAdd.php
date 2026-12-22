<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Command\MeasureThreshold\MeasureThreshold;
use Lares\Training\Model\Athlete\Metric;
use Lares\Training\Model\Athlete\Threshold;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Psl\Str;

#[McpTool(
    name: 'threshold_add',
    description: 'Keeps a new result of a test, or an estimate. The latest of a metric is the one that holds, and the earlier ones stay as its history; a second one of the same day takes the place of the first. The zones do not follow by themselves: propose them, and set them with zones_set.',
    annotations: new ToolAnnotations(destructiveHint: false),
)]
final readonly class ThresholdAdd
{
    public function __construct(
        private Training $training,
    ) {}

    /**
     * @param string $metric One of swimCss (seconds for 100 m), bikeFtp (watts), runThresholdPace (seconds for a kilometre), lthrBike, lthrRun, hrMax, hrRest (beats a minute), weight (kg).
     * @param float $value
     * @param null|string $day When it was measured, as 2026-12-27. Left out, it is today.
     * @param string $how The test, or where the value is from.
     *
     * @return array<string, mixed>
     */
    public function __invoke(string $metric, float $value, ?string $day = null, string $how = ''): array
    {
        $athlete = $this->training->athlete();
        $given = new Given(['metric' => $metric, 'day' => $day]);
        $threshold = new Threshold(
            $given->oneOf('metric', Metric::cases()),
            $value,
            $given->day('day') ?? $this->training->today(),
            Str\trim($how),
        );
        $this->training->send(static fn(): MeasureThreshold => new MeasureThreshold($athlete->person(), $threshold));

        return WrittenAthlete::measured($athlete);
    }
}
