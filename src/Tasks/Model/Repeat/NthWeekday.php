<?php

declare(strict_types=1);

namespace Lares\Tasks\Model\Repeat;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Repeat;
use Override;
use Psl\DateTime\Weekday;

// Every month, on one of its weekdays: the second Saturday, the last Friday.
final readonly class NthWeekday implements Repeat
{
    public function __construct(
        public Nth $nth,
        public Weekday $weekday,
    ) {}

    #[Override]
    public function after(Day $day): Day
    {
        $inThisMonth = $this->in($day->year, $day->month);

        if ($inThisMonth->isAfter($day)) {
            return $inThisMonth;
        }

        $nextMonth = Day::of($day->year, $day->month, 1)->plusMonths(1);

        return $this->in($nextMonth->year, $nextMonth->month);
    }

    #[Override]
    public function from(Day $day): static
    {
        return $this;
    }

    #[Override]
    public function countsFromCompletion(): bool
    {
        return false;
    }

    #[Override]
    public function isSameRuleAs(Repeat $other): bool
    {
        return $other instanceof self && $other->nth === $this->nth && $other->weekday === $this->weekday;
    }

    private function in(int $year, int $month): Day
    {
        if ($this->nth === Nth::Last) {
            $last = Day::inMonth($year, $month, 31);

            return $last->plusDays(-(($last->weekday()->value - $this->weekday->value + 7) % 7));
        }

        $first = Day::of($year, $month, 1);
        $weeks = match ($this->nth) {
            Nth::First => 0,
            Nth::Second => 1,
            Nth::Third => 2,
            Nth::Fourth => 3,
        };

        return $first->plusDays((($this->weekday->value - $first->weekday()->value + 7) % 7) + ($weeks * 7));
    }
}
