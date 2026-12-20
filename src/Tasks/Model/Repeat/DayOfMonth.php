<?php

declare(strict_types=1);

namespace Lares\Tasks\Model\Repeat;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Repeat;
use Override;

// Every month on that day, or on the month's last day when it has no such day: 31 is the end of every month.
final readonly class DayOfMonth implements Repeat
{
    /**
     * @param int<1, 31> $day
     */
    public function __construct(
        public int $day,
    ) {}

    #[Override]
    public function after(Day $day): Day
    {
        $inThisMonth = Day::inMonth($day->year, $day->month, $this->day);

        if ($inThisMonth->isAfter($day)) {
            return $inThisMonth;
        }

        $nextMonth = Day::of($day->year, $day->month, 1)->plusMonths(1);

        return Day::inMonth($nextMonth->year, $nextMonth->month, $this->day);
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
        return $other instanceof self && $other->day === $this->day;
    }
}
