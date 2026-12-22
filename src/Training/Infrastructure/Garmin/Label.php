<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Garmin;

use Psl\Regex;
use Psl\Str;

// PRODUCTIVE_3 as "Productive", NO_STATUS as "No status": the words Garmin names a state by.
final readonly class Label
{
    public static function of(?string $phrase): string
    {
        $words = Regex\replace($phrase ?? '', pattern: '/_\d+$/', replacement: '');

        return Str\capitalize(Str\lowercase(Str\replace($words, needle: '_', replacement: ' ')));
    }
}
