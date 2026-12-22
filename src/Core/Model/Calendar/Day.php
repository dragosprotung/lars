<?php

declare(strict_types=1);

namespace Lares\Core\Model\Calendar;

use Lares\Core\Model\House;
use Psl\DateTime\DateTime;
use Psl\DateTime\Duration;
use Psl\DateTime\Exception\UnexpectedValueException;
use Psl\DateTime\Month;
use Psl\DateTime\Timestamp;
use Psl\DateTime\Timezone;
use Psl\DateTime\Weekday;
use Psl\Math;
use Psl\Regex;
use Psl\Str;

// A day of the calendar, with no time and no zone: a due date, a birthday.
final readonly class Day
{
    private const int SECONDS = 86_400;

    /**
     * @param int<1, 12> $month
     * @param int<1, 31> $day
     */
    private function __construct(
        public int $year,
        public int $month,
        public int $day,
    ) {}

    /**
     * @throws UnexpectedValueException When the calendar has no such day.
     */
    public static function of(int $year, int $month, int $day): self
    {
        if ($month < 1 || $month > 12 || $day < 1 || $day > 31) {
            throw new UnexpectedValueException(Str\format('The calendar has no day %d of month %d.', $day, $month));
        }

        return self::from(DateTime::fromParts(Timezone::UTC, $year, $month, $day));
    }

    // That day of the month, or the month's last day when it is shorter: the 31st of February is its 28th or 29th.
    public static function inMonth(int $year, int $month, int $day): self
    {
        return self::of($year, $month, Math\minva($day, Month::from($month)->getDaysForYear($year)));
    }

    // The day it is in the house at that moment.
    public static function containing(Timestamp $moment): self
    {
        return self::from(DateTime::fromTimestamp($moment, House::TIMEZONE));
    }

    /**
     * @param string $day As `asString()` writes it: 2026-12-20.
     *
     * @throws UnexpectedValueException When the calendar has no such day.
     */
    public static function fromString(string $day): self
    {
        $parts = Regex\first_match(
            $day,
            pattern: '/^(\d{4})-(\d{2})-(\d{2})$/',
            captureGroups: Regex\capture_groups([1, 2, 3]),
        );

        if ($parts === null) {
            throw new UnexpectedValueException(Str\format('"%s" is not a day written as 2026-12-20.', $day));
        }

        return self::of((int) $parts[1], (int) $parts[2], (int) $parts[3]);
    }

    public static function later(self $one, self $other): self
    {
        return $other->isAfter($one) ? $other : $one;
    }

    // Sorts as the days do.
    public function asString(): string
    {
        return Str\format('%04d-%02d-%02d', $this->year, $this->month, $this->day);
    }

    public function plusDays(int $days): self
    {
        return self::from($this->atMidnight()->plusDays($days));
    }

    // The same day of the month that many months on, or that month's last day when it is shorter.
    public function plusMonths(int $months): self
    {
        return self::from($this->atMidnight()->plusMonths($months));
    }

    public function weekday(): Weekday
    {
        return $this->atMidnight()->getWeekday();
    }

    // The Monday of its week, which is the day itself on a Monday.
    public function monday(): self
    {
        return $this->plusDays(Weekday::Monday->value - $this->weekday()->value);
    }

    public function daysUntil(self $other): int
    {
        return Math\div(
            $other->atMidnight()->getTimestamp()->getSeconds() - $this->atMidnight()->getTimestamp()->getSeconds(),
            self::SECONDS,
        );
    }

    public function equals(self $other): bool
    {
        return $this->asString() === $other->asString();
    }

    public function isBefore(self $other): bool
    {
        return $this->asString() < $other->asString();
    }

    public function isAfter(self $other): bool
    {
        return $this->asString() > $other->asString();
    }

    /**
     * The moment the house's clocks show that time on this day.
     * On the night the clocks go forward an hour does not exist: a time inside it is taken an hour later.
     */
    public function at(ClockTime $time): Timestamp
    {
        try {
            return DateTime::fromParts(
                House::TIMEZONE,
                $this->year,
                $this->month,
                $this->day,
                $time->hour,
                $time->minute,
            )->getTimestamp();
        } catch (UnexpectedValueException) {
            // Counted from the house's midnight, the skipped time lands an hour later on its clocks.
            return DateTime::fromParts(House::TIMEZONE, $this->year, $this->month, $this->day)
                ->getTimestamp()
                ->plus(Duration::hours($time->hour))
                ->plus(Duration::minutes($time->minute));
        }
    }

    // In UTC a day is always 24 hours long, which is what counting days needs.
    private function atMidnight(): DateTime
    {
        return DateTime::fromParts(Timezone::UTC, $this->year, $this->month, $this->day);
    }

    private static function from(DateTime $moment): self
    {
        return new self($moment->getYear(), $moment->getMonth(), $moment->getDay());
    }
}
