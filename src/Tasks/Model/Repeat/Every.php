<?php

declare(strict_types=1);

namespace Lares\Tasks\Model\Repeat;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Repeat;
use Override;
use Psl\Math;

/**
 * Every so many days, weeks, months or years, counted from a day the rule remembers.
 * Each date is worked out from that day and not from the one before, so a series from the 31st goes
 * 31.01, 28.02, 31.03 and a short month does not drag it to the 28th for good.
 */
final readonly class Every implements Repeat
{
    /**
     * @param int<1, max> $count
     */
    public function __construct(
        public int $count,
        public Unit $unit,
        public Day $start,
        public bool $fromCompletion = false,
    ) {}

    #[Override]
    public function after(Day $day): Day
    {
        if ($day->isBefore($this->start)) {
            return $this->start;
        }

        return match ($this->unit) {
            Unit::Days => $this->afterInDays($day, $this->count),
            Unit::Weeks => $this->afterInDays($day, $this->count * 7),
            Unit::Months => $this->afterInMonths($day, $this->count),
            Unit::Years => $this->afterInMonths($day, $this->count * 12),
        };
    }

    #[Override]
    public function from(Day $day): static
    {
        return new self($this->count, $this->unit, $day, $this->fromCompletion);
    }

    #[Override]
    public function countsFromCompletion(): bool
    {
        return $this->fromCompletion;
    }

    #[Override]
    public function isSameRuleAs(Repeat $other): bool
    {
        return (
            $other instanceof self
            && $other->count === $this->count
            && $other->unit === $this->unit
            && $other->fromCompletion === $this->fromCompletion
        );
    }

    private function afterInDays(Day $day, int $step): Day
    {
        return $this->start->plusDays((Math\div($this->start->daysUntil($day), $step) + 1) * $step);
    }

    private function afterInMonths(Day $day, int $step): Day
    {
        $months = (($day->year - $this->start->year) * 12) + ($day->month - $this->start->month);
        $steps = Math\div($months, $step);

        do {
            $candidate = $this->start->plusMonths($steps * $step);
            ++$steps;
        } while (!$candidate->isAfter($day));

        return $candidate;
    }
}
