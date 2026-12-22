<?php

declare(strict_types=1);

namespace Lares\Training\Model\Overview;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Session\Amount;
use Lares\Training\Model\Session\Done;

// How it stands with a session on the day it is looked at.
enum Status: string
{
    case Done = 'done';
    // Done without having been planned.
    case Extra = 'extra';
    case Skipped = 'skipped';
    case Missed = 'missed';
    case Today = 'today';
    case Planned = 'planned';

    // One that was done is done, even when it was to be skipped.
    public static function of(Day $day, ?Amount $planned, ?Done $done, bool $skipped, Day $today): self
    {
        return match (true) {
            $done !== null => $planned === null ? self::Extra : self::Done,
            $skipped => self::Skipped,
            $day->isBefore($today) => self::Missed,
            $day->equals($today) => self::Today,
            default => self::Planned,
        };
    }
}
