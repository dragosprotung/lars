<?php

declare(strict_types=1);

namespace Lares\Training\Words;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Overview;
use Lares\Training\Model\Overview\Week;
use Psl\Math;
use Symfony\Contracts\Translation\TranslatorInterface;

// A week of the season in words: the line it has in the calendar, and what one reads when the pointer rests on it.
final readonly class Weeks
{
    public function __construct(
        private TranslatorInterface $translator,
        private Measures $measures,
    ) {}

    // "KW 52 · Base 1 · week 3/4 · 11 h load".
    public function line(Week $week, Overview $overview): string
    {
        return Joined::of([
            $this->translator->trans('training.week.number', ['week' => self::number($week)]),
            $overview->phaseOn($week->start)->name ?? '',
            $week->batch === null
                ? ''
                : $this->translator->trans('training.week.of_batch', [
                    'week' => $week->placeInBatch(),
                    'weeks' => $week->lengthOfBatch(),
                ]),
            $week->target === null ? '' : $this->measures->number($week->target->hours) . ' h ' . $this->type($week),
        ], ' · ');
    }

    public function tip(Week $week, Overview $overview): string
    {
        $phase = $overview->phaseOn($week->start);

        return Joined::of([
            $this->translator->trans('training.week.number_whole', ['week' => self::number($week)]),
            $week->batch === null
                ? ''
                : $this->translator->trans('training.week.batch', [
                    'batch' => $week->batch->name,
                    'status' => $week->batch->status->value,
                    'week' => $week->placeInBatch(),
                    'weeks' => $week->lengthOfBatch(),
                ]),
            $week->target === null
                ? ''
                : $this->translator->trans('training.week.target', [
                    'hours' => $this->measures->number($week->target->hours),
                    'type' => $this->type($week),
                ]),
            $phase === null ? '' : $this->translator->trans('training.week.phase', ['phase' => $phase->name]),
            $week->target->focus ?? '',
        ]);
    }

    private function type(Week $week): string
    {
        return $week->target === null
            ? ''
            : $this->translator->trans('training.week.type.' . $week->target->type->value);
    }

    // The week of the calendar: a week belongs to the year its Thursday lies in.
    private static function number(Week $week): int
    {
        $thursday = $week->start->plusDays(3);

        return Math\div(Day::of($thursday->year, 1, 1)->daysUntil($thursday), denominator: 7) + 1;
    }
}
