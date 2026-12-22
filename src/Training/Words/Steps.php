<?php

declare(strict_types=1);

namespace Lares\Training\Words;

use Lares\Training\Model\Garmin\Workout\End;
use Lares\Training\Model\Garmin\Workout\Step;
use Lares\Training\Model\Garmin\Workout\Swim;
use Psl\Iter;
use Psl\Math;
use Psl\Str;
use Psl\Vec;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The steps of a workout in words. What Garmin names by a key and Lares has no word for, an exercise most of all,
 * is written as Garmin has it, in English.
 */
final readonly class Steps
{
    private const array TYPES = ['warmup', 'cooldown', 'rest', 'recovery', 'interval', 'main'];

    private const array STROKES = [
        'free',
        'any_stroke',
        'backstroke',
        'breaststroke',
        'butterfly',
        'drill',
        'individual_medley',
        'mixed',
    ];

    public function __construct(
        private TranslatorInterface $translator,
        private Measures $measures,
        private Targets $targets,
    ) {}

    /**
     * @param list<Step> $steps
     * @param string $sport The workout's, as Garmin calls it.
     *
     * @return list<Line>
     */
    public function lines(array $steps, string $sport): array
    {
        return Vec\map(
            $steps,
            fn(Step $step): Line => new Line(
                $step->type,
                Iter\contains(self::TYPES, $step->type)
                    ? $this->translator->trans('training.step.type.' . $step->type)
                    : self::plain($step->type),
                Str\join(self::filled([
                    self::plain($step->exercise->name ?? ''),
                    $step->end === null ? '' : $this->end($step->end),
                ]), glue: ' · '),
                $this->details($step, $sport),
                $step->description,
                $step->repeat->times ?? 1,
                $step->repeat->skipLastRest ?? false,
                $step->repeat === null ? [] : $this->lines($step->repeat->steps, $sport),
            ),
        );
    }

    private function end(End $end): string
    {
        $value = $end->value;

        return match (true) {
            $end->kind === 'lap.button' => $this->translator->trans('training.step.until_lap'),
            $value === null => '',
            $end->kind === 'distance' && $value >= 1000.0 => $this->measures->number($value / 1000) . ' km',
            $end->kind === 'distance' => $this->measures->number($value) . ' m',
            $end->kind === 'time', $end->kind === 'fixed.rest' => $this->seconds($value),
            $end->kind === 'reps' => $this->translator->trans('training.step.reps', ['count' => $value]),
            default => Str\trim($this->measures->number($value) . ' ' . $end->kind),
        };
    }

    /**
     * @return list<string>
     */
    private function details(Step $step, string $sport): array
    {
        $weight = $step->exercise?->weightKg;

        return self::filled([
            $weight === null ? '' : $this->measures->number($weight) . ' kg',
            ...($step->swim === null ? [] : $this->swim($step->swim)),
            $step->target === null ? '' : $this->targets->written($step->target, $sport),
            $step->second === null ? '' : $this->targets->written($step->second, $sport),
        ]);
    }

    /**
     * @return list<string>
     */
    private function swim(Swim $swim): array
    {
        return [
            Iter\contains(self::STROKES, $swim->stroke)
                ? $this->translator->trans('training.step.stroke.' . $swim->stroke)
                : self::plain($swim->stroke),
            self::plain($swim->equipment),
            $swim->intensity === null
                ? ''
                : $this->translator->trans('training.step.intensity', [
                    'level' => $this->measures->number($swim->intensity),
                ]),
        ];
    }

    private function seconds(float $seconds): string
    {
        return match (true) {
            $seconds < 60.0 => $this->measures->number($seconds) . ' s',
            ((int) $seconds % 60) === 0 => Math\div((int) $seconds, denominator: 60) . ' min',
            default => $this->measures->clock($seconds) . ' min',
        };
    }

    // GOBLET_SQUAT as "Goblet squat".
    private static function plain(string $key): string
    {
        return Str\capitalize(Str\replace(Str\lowercase($key), needle: '_', replacement: ' '));
    }

    /**
     * @param list<string> $words
     *
     * @return list<string>
     */
    private static function filled(array $words): array
    {
        return Vec\filter($words, static fn(string $word): bool => $word !== '');
    }
}
