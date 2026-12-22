<?php

declare(strict_types=1);

namespace Lares\Training\Model\Overview;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Season;
use Lares\Training\Model\Season\Batch;
use Lares\Training\Model\Season\Week as Target;
use Psl\Dict;
use Psl\Iter;
use Psl\Math;

// One week of the season, from Monday to Sunday.
final readonly class Week
{
    /**
     * @param null|Target $target What the plan wants it to be.
     * @param null|Batch $batch The batch its Monday lies in.
     */
    private function __construct(
        public Day $start,
        public ?Target $target,
        public ?Batch $batch,
        public Totals $totals,
    ) {}

    /**
     * @param list<Entry> $entries
     * @param null|Day $start Null when nothing is in the season yet. Then it has no weeks, nor when its only race lies before its start.
     *
     * @return list<self> From the week it starts in to the one it ends in.
     */
    public static function ofSeason(Season $season, array $entries, ?Day $start, ?Day $end): array
    {
        if ($start === null || $end === null || $end->isBefore($start)) {
            return [];
        }

        $byWeek = Dict\group_by($entries, static fn(Entry $entry): string => $entry->day->monday()->asString());
        $weeks = [];

        for ($monday = $start->monday(); !$monday->isAfter($end); $monday = $monday->plusDays(7)) {
            $weeks[] = new self(
                $monday,
                Iter\search($season->weeks(), static fn(Target $target): bool => $target->start->equals($monday)),
                Iter\search($season->batches(), static fn(Batch $batch): bool => $batch->span->contains($monday)),
                Totals::of($byWeek[$monday->asString()] ?? []),
            );
        }

        return $weeks;
    }

    /**
     * @return null|int<1, max> Which week of its batch it is.
     */
    public function placeInBatch(): ?int
    {
        return $this->batch === null ? null : self::weeks($this->batch->span->start, $this->start);
    }

    /**
     * @return null|int<1, max> How many weeks its batch has.
     */
    public function lengthOfBatch(): ?int
    {
        return $this->batch === null ? null : self::weeks($this->batch->span->start, $this->batch->span->end);
    }

    /**
     * @return int<1, max>
     */
    private static function weeks(Day $from, Day $until): int
    {
        return Math\maxva(1, Math\div($from->daysUntil($until), denominator: 7) + 1);
    }
}
