<?php

declare(strict_types=1);

namespace Lares\Tasks\Model\Repeat;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Repeat;
use Override;
use Psl\DateTime\Exception\UnexpectedValueException;

// Every year on that date. The 29th of February is the 28th in a year that has none.
final readonly class Yearly implements Repeat
{
    // A leap year, so the 29th of February can be asked for.
    private const int A_YEAR_WITH_EVERY_DATE = 2024;

    /**
     * @throws UnexpectedValueException When no year has such a date.
     */
    public function __construct(
        public int $month,
        public int $day,
    ) {
        Day::of(self::A_YEAR_WITH_EVERY_DATE, $month, $day);
    }

    #[Override]
    public function after(Day $day): Day
    {
        $thisYear = Day::inMonth($day->year, $this->month, $this->day);

        return $thisYear->isAfter($day) ? $thisYear : Day::inMonth($day->year + 1, $this->month, $this->day);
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
        return $other instanceof self && $other->month === $this->month && $other->day === $this->day;
    }
}
