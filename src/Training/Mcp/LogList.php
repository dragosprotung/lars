<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Model\Season\Entry;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Psl\Vec;

#[McpTool(
    name: 'log_list',
    description: 'The log of a season from one day to another, oldest first: what was done, changed and decided. Without days it is the last four weeks.',
    annotations: new ToolAnnotations(readOnlyHint: true),
)]
final readonly class LogList
{
    public function __construct(
        private Training $training,
    ) {}

    /**
     * @param null|string $from As 2026-12-21.
     * @param null|string $until The last day, as 2026-12-27.
     * @param null|string $season Its name. Left out, it is the latest.
     *
     * @return array<string, mixed>
     */
    public function __invoke(?string $from = null, ?string $until = null, ?string $season = null): array
    {
        $theSeason = $this->training->season($season);
        $given = new Given(['from' => $from, 'until' => $until]);
        $last = $given->day('until') ?? $this->training->today();
        $first = $given->day('from') ?? $last->plusDays(-27);

        return [
            'season' => $theSeason->name(),
            'from' => $first->asString(),
            'until' => $last->asString(),
            'entries' => WrittenSeason::log(Vec\filter(
                $theSeason->log(),
                static fn(Entry $entry): bool => !$entry->day->isBefore($first) && !$entry->day->isAfter($last),
            )),
        ];
    }
}
