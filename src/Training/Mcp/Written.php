<?php

declare(strict_types=1);

namespace Lares\Training\Mcp;

use Lares\Core\Model\House;
use Psl\DateTime\DateTime;
use Psl\DateTime\Timestamp;
use Psl\Dict;
use Psl\Math;
use Psl\Str;

// What everything that is written out for a program has in common. A field with nothing in it is left out.
final readonly class Written
{
    /**
     * @param array<string, mixed> $fields
     *
     * @return array<string, mixed>
     */
    public static function filled(array $fields): array
    {
        return Dict\filter($fields, static fn(mixed $value): bool => $value !== null && $value !== '' && $value !== []);
    }

    public static function moment(Timestamp $moment): string
    {
        return DateTime::fromTimestamp($moment, House::TIMEZONE)->format('yyyy-MM-dd HH:mm');
    }

    public static function hours(float $minutes): float
    {
        return Math\round($minutes / 60, precision: 1);
    }

    public static function duration(int $seconds): string
    {
        $minutes = Math\div($seconds, denominator: 60);

        return $minutes < 60
            ? Str\format('%d:%02d', $minutes, $seconds % 60)
            : Str\format('%d:%02d:%02d', Math\div($minutes, denominator: 60), $minutes % 60, $seconds % 60);
    }
}
