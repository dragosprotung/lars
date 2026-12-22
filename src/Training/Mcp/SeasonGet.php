<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Model\Season;
use Lares\Training\Projection\GarminSyncs;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Psl\Iter;
use Psl\Math;
use Psl\Vec;

#[McpTool(
    name: 'season_get',
    description: 'Where to start: today, and a season as it stands: its goals, constraints, phases, batches and races, every week with its target and the hours planned and done, the athlete\'s thresholds and zones, the latest entries of its log, and when Garmin was last copied. Its sessions are read with sessions_list.',
    annotations: new ToolAnnotations(readOnlyHint: true),
)]
final readonly class SeasonGet
{
    public function __construct(
        private Training $training,
        private GarminSyncs $syncs,
    ) {}

    /**
     * @param null|string $season Its name. Left out, it is the latest.
     * @param int $log How many of the latest log entries. The others are read with log_list.
     *
     * @return array<string, mixed>
     */
    public function __invoke(?string $season = null, int $log = 3): array
    {
        $athlete = $this->training->athlete();
        $overview = $this->training->overview($this->training->season($season));
        $today = $overview->today;
        $entries = $overview->season->log();

        return [
            'today' => $today->asString(),
            'weekday' => $today->weekday()->name,
            'seasons' => Vec\map($this->training->seasons(), static fn(Season $one): string => $one->name()),
            ...WrittenSeason::season($overview),
            'now' => Written::filled([
                'phase' => $overview->phaseOn($today)?->name,
                'batch' => $overview->weekOf($today)?->batch?->name,
                'weekOfBatch' => $overview->weekOf($today)?->placeInBatch(),
            ]),
            'batches' => WrittenSeason::batches($overview->season),
            'weeks' => WrittenSeason::weeks($overview),
            'races' => Vec\map($overview->races, WrittenSeason::race(...)),
            ...WrittenAthlete::measured($athlete),
            'log' => WrittenSeason::log(Vec\slice($entries, start: Math\maxva(
                0,
                Iter\count($entries) - Math\maxva(0, $log),
            ))),
            'logEntries' => Iter\count($entries),
            'garmin' => WrittenAthlete::syncs($this->syncs->of($athlete->person())),
        ];
    }
}
