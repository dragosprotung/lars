<?php

declare(strict_types=1);

namespace Lares\Tasks\Model\Round;

// The first three move freely between each other. The other three are ends.
enum State: string
{
    case Open = 'open';
    case InProgress = 'in-progress';
    case Waiting = 'waiting';
    case Done = 'done';
    case Skipped = 'skipped';
    case Closed = 'closed';

    public function isAnEnd(): bool
    {
        return match ($this) {
            self::Open, self::InProgress, self::Waiting => false,
            self::Done, self::Skipped, self::Closed => true,
        };
    }
}
