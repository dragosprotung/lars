<?php

declare(strict_types=1);

namespace Lares\Training\Words;

use Psl\Str;
use Psl\Vec;

// Words put together, those that say nothing left out.
final readonly class Joined
{
    /**
     * @param list<string> $parts
     */
    public static function of(array $parts, string $by = "\n"): string
    {
        return Str\join(Vec\filter($parts, static fn(string $part): bool => $part !== ''), $by);
    }
}
