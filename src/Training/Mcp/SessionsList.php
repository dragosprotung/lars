<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Training\Model\Overview\Entry;
use Lares\Training\Model\Overview\Totals;
use Lares\Training\Model\Sport;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Capability\Attribute\McpTool;
use Psl\Vec;

#[McpTool(
    name: 'sessions_list',
    description: 'The sessions from one day to another, as they stand: planned, done (from Garmin\'s activities, matched by day and sport, or said by hand), skipped or missed, what they are done by, and the activities nobody planned (status "extra"). Without days it is this week and the next. A whole season is long: ask for the weeks you need.',
    annotations: new ToolAnnotations(readOnlyHint: true),
)]
final readonly class SessionsList
{
    public function __construct(
        private Training $training,
    ) {}

    /**
     * @param null|string $from As 2026-12-21. Left out, it is the Monday of this week.
     * @param null|string $until The last day, as 2026-12-27. Left out, it is the Sunday of the week after "from".
     * @param null|string $sport One of swim, bike, run, strength, mobility, other.
     * @param null|string $season Its name. Left out, it is the latest.
     *
     * @return array<string, mixed>
     */
    public function __invoke(
        ?string $from = null,
        ?string $until = null,
        ?string $sport = null,
        ?string $season = null,
    ): array {
        $overview = $this->training->overview($this->training->season($season));
        $given = new Given(['from' => $from, 'until' => $until, 'sport' => $sport]);
        $first = $given->day('from') ?? $overview->today->monday();
        $last = $given->day('until') ?? $first->monday()->plusDays(13);
        $wanted = $sport === null ? null : $given->oneOf('sport', Sport::cases());

        $entries = Vec\filter(
            $overview->entries,
            static fn(Entry $entry): bool => (
                !$entry->day->isBefore($first)
                && !$entry->day->isAfter($last)
                && ($wanted === null || $entry->sport === $wanted)
            ),
        );
        $totals = Totals::of($entries);

        return [
            'today' => $overview->today->asString(),
            'season' => $overview->season->name(),
            'from' => $first->asString(),
            'until' => $last->asString(),
            'plannedHours' => Written::hours($totals->planned),
            'doneHours' => Written::hours($totals->done),
            'sessions' => WrittenSession::entries($overview, $entries),
        ];
    }
}
