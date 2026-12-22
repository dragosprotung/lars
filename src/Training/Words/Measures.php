<?php

declare(strict_types=1);

namespace Lares\Training\Words;

use Lares\Core\Model\House;
use Lares\Training\Model\Session\Amount;
use Lares\Training\Model\Sport;
use NumberFormatter;
use Psl\Math;
use Psl\Str;
use Symfony\Component\Translation\LocaleSwitcher;

// Times, distances and numbers as they are written for the one who reads them.
final readonly class Measures
{
    public function __construct(
        private LocaleSwitcher $locale,
    ) {}

    // "1h30", "2h", "45m".
    public function time(float $minutes): string
    {
        $whole = (int) Math\round($minutes);
        $hours = Math\div($whole, denominator: 60);
        $rest = $whole % 60;

        return match (true) {
            $hours === 0 => $rest . 'm',
            $rest === 0 => $hours . 'h',
            default => Str\format('%dh%02d', $hours, $rest),
        };
    }

    // "12.5 h".
    public function hours(float $minutes): string
    {
        return $this->number($minutes / 60, decimals: 1, atLeast: 1) . ' h';
    }

    // "5:00:00", or "4:30" under an hour.
    public function long(int $seconds): string
    {
        $rest = Str\format('%02d', $seconds % 60);
        $minutes = Math\div($seconds, denominator: 60);

        return $minutes < 60
            ? $minutes . ':' . $rest
            : Str\format('%d:%02d:', Math\div($minutes, denominator: 60), $minutes % 60) . $rest;
    }

    // "4:30".
    public function clock(float $seconds): string
    {
        $whole = (int) Math\round($seconds);

        return Str\format('%d:%02d', Math\div($whole, denominator: 60), $whole % 60);
    }

    // Swimming in metres, everything else in kilometres. Empty without a distance.
    public function distance(?float $km, Sport $sport): string
    {
        return match (true) {
            $km === null, $km === 0.0 => '',
            $sport === Sport::Swim => (int) Math\round($km * 1000) . ' m',
            default => $this->number($km, decimals: 1, atLeast: 1) . ' km',
        };
    }

    // "1h01 · 30.5 km".
    public function amount(Amount $amount, Sport $sport): string
    {
        $distance = $this->distance($amount->km, $sport);

        return $this->time($amount->minutes) . ($distance === '' ? '' : ' · ' . $distance);
    }

    public function number(float $number, int $decimals = 2, int $atLeast = 0): string
    {
        $formatter = new NumberFormatter(House::locale($this->locale->getLocale())->value, NumberFormatter::DECIMAL);
        $formatter->setAttribute(NumberFormatter::GROUPING_USED, 0);
        $formatter->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, $atLeast);
        $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, $decimals);

        return (string) $formatter->format($number);
    }
}
