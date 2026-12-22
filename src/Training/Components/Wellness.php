<?php

declare(strict_types=1);

namespace Lares\Training\Components;

use Lares\Core\Calendar\Dates;
use Lares\Core\Model\Calendar\Day;
use Lares\Training\Components\Wellness\Newest;
use Lares\Training\Components\Wellness\Tile;
use Lares\Training\Components\Wellness\WeightOverTime;
use Lares\Training\Model\Garmin\Wellness as OfADay;
use Lares\Training\Model\Garmin\Wellness\Readings;
use Lares\Training\Model\Overview;
use Lares\Training\Projection\Health;
use Lares\Training\Words\GarminWords;
use Lares\Training\Words\Joined;
use Lares\Training\Words\Measures;
use Lares\Training\Words\Tone;
use Psl\Str;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * What Garmin says of the athlete's body. Garmin fills a day little by little, the night's values only after waking up,
 * so each value is the newest there is, with its day when that is not the latest one.
 */
#[AsTwigComponent]
final class Wellness
{
    public Overview $overview;

    private ?Newest $newest = null;

    public function __construct(
        private readonly Health $health,
        private readonly GarminWords $words,
        private readonly Measures $measures,
        private readonly TranslatorInterface $translator,
        public readonly Dates $dates,
    ) {}

    public function latest(): ?OfADay
    {
        return $this->newest()->latest;
    }

    /**
     * @return list<Tile>
     */
    public function tiles(): array
    {
        [$status, $statusFrom] = $this->newest()->value(static fn(Readings $of): mixed => $of->status);
        [$readiness, $readinessFrom] = $this->newest()->value(static fn(Readings $of): mixed => $of->readiness);
        [$battery, $batteryFrom] = $this->newest()->value(static fn(Readings $of): mixed => $of->bodyBattery);
        [$hrv, $hrvFrom] = $this->newest()->value(static fn(Readings $of): mixed => $of->heartRateVariability);
        [$sleep, $sleepFrom] = $this->newest()->value(static fn(Readings $of): mixed => $of->sleep);
        $level = $battery?->current;

        return [
            $this->tile(
                'status',
                $this->words->in($status->status ?? ''),
                [
                    $this->said('load', $status?->acuteLoad),
                    ($status->loadRatio ?? '') === ''
                        ? ''
                        : $this->translator->trans('training.wellness.ratio', [
                            'ratio' => Str\lowercase($this->words->in($status->loadRatio)),
                        ]),
                ],
                $statusFrom,
                tone: Tone::of($status->status ?? ''),
            ),
            $this->tile(
                'readiness',
                $this->whole($readiness?->score),
                [
                    $this->words->in($readiness->level ?? ''),
                    $this->said('recovery', $readiness?->recoveryHours),
                ],
                $readinessFrom,
            )->withSubTone(Tone::of($readiness->level ?? '')),
            $this->tile(
                'body_battery',
                $this->whole($level),
                [
                    $this->said('high', $battery?->high),
                    $this->said('low', $battery?->low),
                ],
                $batteryFrom,
                tone: Tone::ofBodyBattery($level),
            ),
            $this->tile(
                'hrv',
                $hrv?->lastNight === null ? '' : $this->whole($hrv->lastNight) . ' ms',
                [
                    $this->words->in($hrv->status ?? ''),
                    $this->said('weekly', $hrv?->weekly),
                ],
                $hrvFrom,
            )->withSubTone(Tone::of($hrv->status ?? '')),
            $this->tile(
                'sleep',
                $this->whole($sleep?->score),
                [
                    $this->words->in($sleep->quality ?? ''),
                    $sleep?->minutes === null ? '' : $this->measures->time($sleep->minutes),
                ],
                $sleepFrom,
            )->withSubTone(Tone::of($sleep->quality ?? '')),
        ];
    }

    private function said(string $what, ?float $number): string
    {
        return (
            $number === null
                ? ''
                : $this->translator->trans('training.wellness.' . $what, ['number' => $this->whole($number)])
        );
    }

    private function whole(?float $number): string
    {
        return $number === null ? '' : $this->measures->number($number, decimals: 0);
    }

    // The weight is a value of its own kind: it has a line.
    public function weight(): WeightOverTime
    {
        return new WeightOverTime(
            $this->health->weighIns($this->overview->season->athlete(), $this->overview->today),
            $this->measures,
        );
    }

    /**
     * @param list<string> $sub
     * @param Tone $tone Of the value itself.
     */
    private function tile(string $label, string $value, array $sub, ?Day $from, Tone $tone = Tone::Neutral): Tile
    {
        return new Tile(
            $this->translator->trans('training.wellness.' . $label),
            $value === '' ? '-' : $value,
            Joined::of($sub, by: ' · '),
            $from,
            $tone,
        );
    }

    private function newest(): Newest
    {
        return $this->newest ??= new Newest($this->health->days(
            $this->overview->season->athlete(),
            $this->overview->today,
        ));
    }
}
