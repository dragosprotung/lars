<?php

declare(strict_types=1);

namespace Lares\Core\Calendar;

use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\House;
use Psl\DateTime\DateTime;
use Psl\DateTime\Timestamp;
use Psl\DateTime\Weekday;
use Psl\Locale\Locale;
use Psl\Str;
use Symfony\Component\Translation\LocaleSwitcher;
use Symfony\Contracts\Translation\TranslatorInterface;

// How a day is written for the one who reads it, in their language: day before month, and the weekday in front.
final readonly class Dates
{
    public function __construct(
        private LocaleSwitcher $locale,
        private TranslatorInterface $translator,
    ) {}

    // "Sat 26.12.", with the year when it is not this one.
    public function short(Day $day, Day $today): string
    {
        return $this->written($day, $day->year === $today->year ? 'EEE dd.MM.' : 'EEE dd.MM.y');
    }

    // Today, tomorrow and yesterday by their names; any other day as `short()` writes it.
    public function near(Day $day, Day $today): string
    {
        return match ($today->daysUntil($day)) {
            0 => $this->translator->trans('core.day.today'),
            1 => $this->translator->trans('core.day.tomorrow'),
            -1 => $this->translator->trans('core.day.yesterday'),
            default => $this->short($day, $today),
        };
    }

    // "20.12.2026".
    public function day(Day $day): string
    {
        return $this->written($day, 'dd.MM.y');
    }

    // "Sunday 20.12.2026".
    public function long(Day $day): string
    {
        return $this->written($day, 'EEEE dd.MM.y');
    }

    // "24.12.": a day of every year.
    public function yearly(int $month, int $day): string
    {
        return Str\format('%02d.%02d.', $day, $month);
    }

    // "Saturday".
    public function weekday(Weekday $weekday): string
    {
        // The first of January 2024 was a Monday.
        return $this->written(Day::of(2024, 1, $weekday->value), 'EEEE');
    }

    // "21.12.2026 18:04", on the house's clocks.
    public function moment(Timestamp $moment): string
    {
        return DateTime::fromTimestamp($moment, House::TIMEZONE)->format('dd.MM.y HH:mm', locale: $this->locale());
    }

    // "January".
    public function monthName(int $month): string
    {
        return $this->written(Day::of(2024, $month, 1), 'LLLL');
    }

    // "January 2027".
    public function month(int $year, int $month): string
    {
        return $this->written(Day::of($year, $month, 1), 'LLLL y');
    }

    private function written(Day $day, string $pattern): string
    {
        return DateTime::fromTimestamp($day->at(ClockTime::of(12, 0)), House::TIMEZONE)->format(
            $pattern,
            locale: $this->locale(),
        );
    }

    private function locale(): Locale
    {
        return House::locale($this->locale->getLocale());
    }
}
