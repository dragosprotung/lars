<?php

declare(strict_types=1);

namespace Lares\Training\Words;

// Whether what Garmin says of a value is good, middling or bad news. Nothing is said of what is neither.
enum Tone: string
{
    case Good = 'good';
    case Middling = 'warn';
    case Bad = 'bad';
    case Neutral = '';

    // Garmin's words for all of its values, since none of them means two things.
    public static function of(string $words): self
    {
        return match ($words) {
            'Productive', 'Peaking', 'Prime', 'High', 'Balanced', 'Excellent', 'Good' => self::Good,
            'Detraining', 'Moderate', 'Unbalanced', 'Fair' => self::Middling,
            'Unproductive', 'Overreaching', 'Strained', 'Low', 'Poor' => self::Bad,
            default => self::Neutral,
        };
    }

    public static function ofBodyBattery(?float $level): self
    {
        return match (true) {
            $level === null => self::Neutral,
            $level >= 70.0 => self::Good,
            $level >= 30.0 => self::Middling,
            default => self::Bad,
        };
    }
}
