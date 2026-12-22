<?php

declare(strict_types=1);

namespace Lares\Training\Components;

use Lares\Core\Calendar\Dates;
use Lares\Training\Model\Overview;
use Lares\Training\Model\Overview\Entry;
use Lares\Training\Model\Race;
use Lares\Training\Model\Race\Priority;
use Lares\Training\Model\Sport;
use Lares\Training\Words\Measures;
use Lares\Training\Words\Signs;
use Psl\Iter;
use Psl\Math;
use Psl\Vec;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

// The season in a few numbers.
#[AsTwigComponent]
final class Figures
{
    public Overview $overview;

    public function __construct(
        public readonly Measures $measures,
        public readonly Signs $signs,
        private readonly TranslatorInterface $translator,
        private readonly Dates $dates,
    ) {}

    /**
     * @return list<array{label: string, value: string, sub: string}>
     */
    public function tiles(): array
    {
        $toDate = $this->overview->toDate();
        $due = $this->overview->due();
        $done = Iter\count(Vec\filter($due, static fn(Entry $entry): bool => $entry->done !== null));
        $all = Iter\count($due);
        $week = $this->overview->weekOf($this->overview->today)?->totals;

        return [
            $this->tile(
                'done',
                $this->measures->hours($toDate->done),
                $this->translator->trans('training.figures.of_planned_to_date', [
                    'hours' => $this->measures->hours($toDate->planned),
                ]),
            ),
            $this->tile(
                'compliance',
                $all === 0 ? '-' : (int) Math\round((100 * $done) / $all) . '%',
                $this->translator->trans('training.figures.of_sessions', ['done' => $done, 'all' => $all]),
            ),
            $this->tile(
                'this_week',
                $this->measures->hours($week->done ?? 0.0),
                $this->translator->trans('training.figures.of_planned', [
                    'hours' => $this->measures->hours($week->planned ?? 0.0),
                ]),
            ),
            $this->race('next_race', $this->overview->nextRace()),
            $this->race('next_a_race', $this->overview->nextRace(Priority::A)),
        ];
    }

    /**
     * @return list<array{sport: Sport, minutes: float, km: float}> What was done of each sport so far, in their order.
     */
    public function sports(): array
    {
        $toDate = $this->overview->toDate();

        return Vec\map(
            Vec\filter(Sport::cases(), static fn(Sport $sport): bool => ($toDate->minutes[$sport->value] ?? 0.0) > 0.0),
            static fn(Sport $sport): array => [
                'sport' => $sport,
                'minutes' => $toDate->minutes[$sport->value] ?? 0.0,
                'km' => $toDate->km[$sport->value] ?? 0.0,
            ],
        );
    }

    /**
     * @return array{label: string, value: string, sub: string}
     */
    private function race(string $label, ?Race $race): array
    {
        if ($race === null) {
            return $this->tile($label, '-', $this->translator->trans('training.figures.none'));
        }

        $event = $race->event();

        return $this->tile(
            $label,
            $this->translator->trans('training.figures.days_left', [
                'days' => $this->overview->today->daysUntil($event->day),
            ]),
            $event->name
            . ' · '
            . $this->dates->short($event->day, $this->overview->today)
            . ($event->confirmed ? '' : ' (' . $this->translator->trans('training.race.unconfirmed_short') . ')'),
        );
    }

    /**
     * @return array{label: string, value: string, sub: string}
     */
    private function tile(string $label, string $value, string $sub): array
    {
        return ['label' => $this->translator->trans('training.figures.' . $label), 'value' => $value, 'sub' => $sub];
    }
}
