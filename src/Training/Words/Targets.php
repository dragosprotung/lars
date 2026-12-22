<?php

declare(strict_types=1);

namespace Lares\Training\Words;

use Lares\Training\Model\Garmin\Workout\Target;
use Psl\Math;
use Symfony\Contracts\Translation\TranslatorInterface;

// What a step of a workout is to be done at, in words: "HR 135-150", "4:30-4:15 /km".
final readonly class Targets
{
    private const string SWIMMING = 'swimming';

    public function __construct(
        private TranslatorInterface $translator,
        private Measures $measures,
    ) {}

    public function written(Target $target, string $sport): string
    {
        $zone = $target->zone === null ? null : ['zone' => $this->measures->number($target->zone)];

        return match ($target->kind) {
            'heart.rate.zone' => $zone === null
                ? $this->translator->trans('training.step.heart_rate', ['range' => $this->range($target)])
                : $this->translator->trans('training.step.heart_rate_zone', $zone),
            'power.zone', 'power.between' => $zone === null
                ? $this->range($target) . ' W'
                : $this->translator->trans('training.step.power_zone', $zone),
            'pace.zone', 'speed.zone' => $this->pace($target, $sport),
            'cadence' => $this->translator->trans('training.step.cadence', ['range' => $this->range($target)]),
            default => $target->kind,
        };
    }

    private function range(Target $target): string
    {
        [$low, $high] = [$target->low, $target->high];

        return $low === null || $high === null
            ? ''
            : $this->measures->number(Math\minva($low, $high)) . '-' . $this->measures->number(Math\maxva($low, $high));
    }

    // Garmin keeps a pace in metres a second. The slower one comes first, as the numbers of the others do.
    private function pace(Target $target, string $sport): string
    {
        [$low, $high] = [$target->low ?? 0.0, $target->high ?? 0.0];

        if ($low <= 0.0 || $high <= 0.0) {
            return '';
        }

        [$metres, $unit] = $sport === self::SWIMMING ? [100, '/100 m'] : [1000, '/km'];

        return (
            $this->measures->clock($metres / Math\minva($low, $high))
            . '-'
            . $this->measures->clock($metres / Math\maxva($low, $high))
            . ' '
            . $unit
        );
    }
}
