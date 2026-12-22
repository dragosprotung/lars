<?php

declare(strict_types=1);

namespace Lares\Training\Model;

use DomainException;
use Lares\Core\Model\Calendar\Day;

// What was asked can not be true of any plan: an end before its start, two phases at once.
// A plan that is only unwise is let through, since that is the athlete's to decide.
final class Impossible extends DomainException
{
    public static function endsBeforeItStarts(Day $start, Day $end): self
    {
        return new self(
            'It would start on ' . $start->asString() . ' and end before that, on ' . $end->asString() . '.',
        );
    }

    public static function atTheSameTime(string $one, string $other): self
    {
        return new self('"' . $one . '" and "' . $other . '" would lie on the same days.');
    }

    public static function weekNotFromMonday(Day $start): self
    {
        return new self('A week starts on a Monday, and ' . $start->asString() . ' is none.');
    }

    public static function weekTwice(Day $start): self
    {
        return new self('The week of ' . $start->asString() . ' would have two targets.');
    }

    public static function doneAndSkipped(Day $day): self
    {
        return new self('A session on ' . $day->asString() . ' would be done and skipped at once.');
    }

    public static function lessThanNothing(): self
    {
        return new self('A time or a distance can not be less than nothing.');
    }

    public static function rulesMovedOn(int $version): self
    {
        return new self(
            'The rules are at version ' . $version . ' by now: read them again, and write the next version from that.',
        );
    }

    public static function zoneWithoutBounds(string $zone): self
    {
        return new self('The zone "' . $zone . '" has neither a lower nor an upper bound.');
    }
}
