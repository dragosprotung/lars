<?php

declare(strict_types=1);

namespace Lares\Training\Components;

use Lares\Core\Calendar\Dates;
use Lares\Core\Model\Calendar\Day;
use Lares\Training\Components\Timeline\Scale;
use Lares\Training\Model\Overview;
use Lares\Training\Model\Overview\Week;
use Lares\Training\Model\Race;
use Lares\Training\Model\Season\Batch;
use Lares\Training\Model\Season\Phase;
use Lares\Training\Model\Sport;
use Lares\Training\Words\Measures;
use Lares\Training\Words\Signs;
use Psl\Iter;
use Psl\Math;
use Psl\Regex;
use Psl\Str;
use Psl\Vec;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

// The whole season on one line: its phases, darker the more hours they have, its batches, the races and today.
#[AsTwigComponent]
final class Timeline
{
    public Overview $overview;

    public function __construct(
        public readonly Dates $dates,
        public readonly Signs $signs,
        private readonly Measures $measures,
    ) {}

    /**
     * @return list<array{phase: Phase, columns: string, weeks: int, hours: string, shade: int, now: bool}>
     */
    public function phases(): array
    {
        $scale = Scale::of($this->overview);
        $most = Math\max([1.0, ...self::hours($this->overview->weeks)]);
        $now = $this->overview->phaseOn($this->overview->today);

        return Vec\map($this->overview->season->phases(), function (Phase $phase) use ($most, $now, $scale): array {
            $weeks = Vec\filter(
                $this->overview->weeks,
                static fn(Week $week): bool => $phase->span->contains($week->start),
            );
            $hours = self::hours($weeks);

            return [
                'phase' => $phase,
                'columns' => $scale->columns($phase->span),
                'weeks' => Iter\count($weeks),
                'hours' => $this->range($hours),
                // How much of the ink is mixed into it, in percent.
                'shade' => (int) Math\round(12 + ((58 * (Math\mean($hours) ?? 0.0)) / $most)),
                'now' => $phase === $now,
            ];
        });
    }

    /**
     * @return list<array{batch: Batch, columns: string, label: string}>
     */
    public function batches(): array
    {
        $scale = Scale::of($this->overview);

        return Vec\map($this->overview->season->batches(), static fn(Batch $batch): array => [
            'batch' => $batch,
            'columns' => $scale->columns($batch->span),
            // "Batch 3" as 3, and "Transition" as T.
            'label' => Regex\first_match($batch->name, pattern: '/\d+/')[0] ?? Str\slice(
                $batch->name,
                offset: 0,
                length: 1,
            ),
        ]);
    }

    /**
     * @return list<array{race: Race, left: float, side: string, row: int}> A name near an end of the line is on the inner side; two rows by turns keep near ones readable.
     */
    public function races(): array
    {
        $scale = Scale::of($this->overview);

        return Vec\map_with_key($this->overview->races, static function (int $place, Race $race) use ($scale): array {
            $left = $scale->left($race->event()->day);

            return [
                'race' => $race,
                'left' => $left,
                'row' => $place % 2,
                'side' => match (true) {
                    $left > 85.0 => 'end',
                    $left < 15.0 => 'start',
                    default => 'middle',
                },
            ];
        });
    }

    /**
     * @return list<array{name: string, left: float}> Each month that begins within the season.
     */
    public function months(): array
    {
        $scale = Scale::of($this->overview);
        [$first, $last] = [$scale->first, $scale->last];
        $months = [];

        for (
            $day = Day::of($first->year, $first->month, 1)->plusMonths(1);
            $day->isBefore($last);
            $day = $day->plusMonths(1)
        ) {
            $months[] = [
                'name' => Str\slice($this->dates->monthName($day->month), offset: 0, length: 3),
                'left' => $scale->left($day),
            ];
        }

        return $months;
    }

    // Where today is. Null outside the season.
    public function today(): ?float
    {
        $scale = Scale::of($this->overview);
        $today = $this->overview->today;

        return $today->isBefore($scale->first) || !$today->isBefore($scale->last) ? null : $scale->left($today);
    }

    /**
     * @return list<Sport>
     */
    public function sports(): array
    {
        return Vec\filter(Sport::cases(), static fn(Sport $sport): bool => $sport->isTraining());
    }

    /**
     * @param list<float> $hours
     */
    private function range(array $hours): string
    {
        if ($hours === []) {
            return '';
        }

        [$least, $most] = [Math\min($hours), Math\max($hours)];

        return $least === $most
            ? $this->measures->number($least) . ' h'
            : $this->measures->number($least) . '-' . $this->measures->number($most) . ' h';
    }

    /**
     * @param list<Week> $weeks
     *
     * @return list<float>
     */
    private static function hours(array $weeks): array
    {
        return Vec\filter_nulls(Vec\map($weeks, static fn(Week $week): ?float => $week->target?->hours));
    }
}
