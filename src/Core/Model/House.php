<?php

declare(strict_types=1);

namespace Lares\Core\Model;

use Psl\DateTime\Timezone;
use Psl\Locale\Locale;

// What is true of the house as a whole. A setting once there are settings.
final readonly class House
{
    public const Timezone TIMEZONE = Timezone::EuropeBerlin;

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
