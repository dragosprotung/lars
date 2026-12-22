<?php

declare(strict_types=1);

namespace Lares\Training\Components\Wellness;

use Lares\Training\Model\Garmin\WeighIn;
use Lares\Training\Words\Measures;
use Psl\Iter;
use Psl\Math;
use Psl\Str;
use Psl\Vec;

// The weight of an athlete, how it changed, and the line it makes.
final readonly class WeightOverTime
{
    // The size of the drawing.
    private const int WIDTH = 96;
    private const int HEIGHT = 32;

    public ?WeighIn $last;

    // The one of about four weeks before, or else the first there is. Null when there is only one.
    public ?WeighIn $before;

    /**
     * @param list<WeighIn> $weighIns Oldest first.
     */
    public function __construct(
        private array $weighIns,
        private Measures $measures,
    ) {
        $last = Iter\last($weighIns);
        $fourWeeksAgo = $last?->day()->plusDays(-28);
        $before = Iter\last(Vec\filter(
            $weighIns,
            static fn(WeighIn $weighIn): bool => $fourWeeksAgo !== null && !$weighIn->day()->isAfter($fourWeeksAgo),
        )) ?? Iter\first($weighIns);

        $this->last = $last;
        $this->before = $before === $last ? null : $before;
    }

    public function value(): string
    {
        return $this->last === null ? '-' : $this->measures->number($this->last->kg(), decimals: 1, atLeast: 1) . ' kg';
    }

    // "+0.5". Empty without one to compare with.
    public function change(): string
    {
        if ($this->last === null || $this->before === null) {
            return '';
        }

        $change = Math\round($this->last->kg() - $this->before->kg(), precision: 1);

        return ($change > 0.0 ? '+' : '') . $this->measures->number($change, decimals: 1, atLeast: 1);
    }

    // The weeks that change took.
    public function weeks(): int
    {
        return $this->last === null || $this->before === null
            ? 0
            : (int) Math\round($this->before->day()->daysUntil($this->last->day()) / 7);
    }

    /**
     * @return string The points of the line. Empty when there are not two to draw one between.
     */
    public function line(): string
    {
        $kg = Vec\map($this->weighIns, static fn(WeighIn $weighIn): float => $weighIn->kg());
        $last = Iter\count($kg) - 1;

        if ($last < 1) {
            return '';
        }

        [$lowest, $highest] = [Math\min($kg), Math\max($kg)];
        $span = Math\maxva(0.1, $highest - $lowest);

        return Str\join(Vec\map_with_key($kg, static fn(int $place, float $one): string => Str\format(
            '%.1F,%.1F',
            2 + (($place * (self::WIDTH - 4)) / $last),
            2 + ((1 - (($one - $lowest) / $span)) * (self::HEIGHT - 4)),
        )), glue: ' ');
    }
}
