<?php

declare(strict_types=1);

namespace Lares\Training\Words;

use Lares\Core\Calendar\Dates;
use Lares\Training\Model\Overview\Entry;
use Lares\Training\Model\Race;
use Lares\Training\Model\Session\GarminWorkout;
use Lares\Training\Model\Session\ZwiftWorkout;
use Psl\Math;
use Psl\Str;
use Symfony\Contracts\Translation\TranslatorInterface;

// What one reads of a session or a race when the pointer rests on it in the calendar.
final readonly class Tips
{
    public function __construct(
        private TranslatorInterface $translator,
        private Measures $measures,
        private Dates $dates,
    ) {}

    public function session(Entry $entry): string
    {
        $workout = $entry->session?->definition()->workout;
        $heartRate = $entry->done?->heartRate;

        return Joined::of([
            $this->title($entry),
            match (true) {
                $workout instanceof GarminWorkout => $this->translator->trans('training.session.garmin_workout'),
                $workout instanceof ZwiftWorkout => $this->translator->trans('training.session.zwift_workout')
                    . ': '
                    . $workout->name,
                $entry->planned !== null => $this->translator->trans('training.session.draft_whole'),
                default => '',
            },
            $entry->planned === null
                ? ''
                : $this->translator->trans('training.session.planned')
                . ': '
                . $this->measures->amount($entry->planned, $entry->sport),
            $entry->done === null
                ? ''
                : $this->translator->trans('training.session.done')
                . ': '
                . $this->measures->amount($entry->done->amount, $entry->sport)
                . (
                    $heartRate === null
                        ? ''
                        : ' · ' . $this->translator->trans('training.session.heart_rate', ['beats' => $heartRate])
                ),
            $this->translator->trans('training.status.' . $entry->status->value),
        ]);
    }

    public function race(Race $race): string
    {
        [$event, $aim] = [$race->event(), $race->aim()];
        $time = $aim->seconds === null ? '' : self::clock($aim->seconds);

        return Joined::of([
            $event->name . ' (' . $aim->priority->value . ')',
            $event->confirmed ? '' : $this->translator->trans('training.race.unconfirmed'),
            Joined::of([
                $this->translator->trans('training.discipline.' . $event->discipline->value),
                $event->distance,
            ], ' · '),
            $event->start === null
                ? ''
                : $this->translator->trans('training.race.start', ['time' => $event->start->asString()]),
            $time === '' && $aim->goal === ''
                ? ''
                : $this->translator->trans('training.race.goal', [
                    'goal' => Joined::of([$time, $aim->goal], ' · '),
                ]),
            $this->translator->trans($race->isSignedUp() ? 'training.race.signed_up' : 'training.race.not_signed_up'),
        ]);
    }

    public function signUp(Race $race): string
    {
        return $this->translator->trans('training.race.sign_up_on', [
            'race' => $race->event()->name,
            'day' => $this->dates->long($race->event()->day),
        ]);
    }

    // Its own title, or else its sport.
    public function title(Entry $entry): string
    {
        return $entry->title === ''
            ? $this->translator->trans('training.sport.' . $entry->sport->value)
            : $entry->title;
    }

    // "5:00:00".
    private static function clock(int $seconds): string
    {
        return Str\format(
            '%d:%02d:%02d',
            Math\div($seconds, denominator: 3600),
            Math\div($seconds, denominator: 60) % 60,
            $seconds % 60,
        );
    }
}
