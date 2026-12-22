<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure;

use RuntimeException;
use Throwable;

// JSON from outside is not what was expected, and where.
final class Unreadable extends RuntimeException
{
    public static function at(string $where, Throwable $why): self
    {
        return new self($where . ' can not be read: ' . $why->getMessage(), previous: $why);
    }

    public static function missing(string $where): self
    {
        return new self($where . ' is missing.');
    }

    public static function unknown(string $where): self
    {
        return new self($where . ' is not known here, and would be lost.');
    }
}
