<?php

declare(strict_types=1);

namespace Lares\Core\Model;

use Lares\Core\Model\Calendar\ClockTime;
use Psl\DateTime\Timezone;
use Psl\Locale\Locale;

// What is true of the house as a whole. A setting once there are settings.
final readonly class House
{
    public const Timezone TIMEZONE = Timezone::EuropeBerlin;

    // When the house is reminded of something that has a day and no time of its own.
    public static function remindsAt(): ClockTime
    {
        return ClockTime::of(9, 0);
    }

    // How a language writes dates here. English is the British one: day before month, and a 24-hour clock.
    public static function locale(string $language): Locale
    {
        return match ($language) {
            'ro' => Locale::RomanianRomania,
            'de' => Locale::GermanGermany,
            default => Locale::EnglishUnitedKingdom,
        };
    }
}
