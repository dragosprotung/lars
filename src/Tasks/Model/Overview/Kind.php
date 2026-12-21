<?php

declare(strict_types=1);

namespace Lares\Tasks\Model\Overview;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Round\State;
use Psl\DateTime\Weekday;

// The groups of the overview, in the order they are listed.
enum Kind: string
{
    case InProgress = 'in-progress';
    case Overdue = 'overdue';
    case Today = 'today';
    case Tomorrow = 'tomorrow';
    case ThisWeek = 'this-week';
    case NextWeek = 'next-week';
    case Later = 'later';
    case NoDate = 'no-date';
    case Waiting = 'waiting';

    // Only when asked for: what has ended, done or closed, the latest first.
    case Ended = 'ended';

    // The group of a round: by its state when it is in progress or waiting, by its day otherwise.
    public static function ofRound(Round $round, Day $today): self
    {
        if ($round->state() === State::InProgress) {
            return self::InProgress;
        }

        if ($round->state() === State::Waiting) {
            $checkAgain = $round->checkAgain();

            return $checkAgain !== null && !$checkAgain->isAfter($today) ? self::Today : self::Waiting;
        }

        $day = $round->day();

        if ($day === null) {
            return self::NoDate;
        }

        $startBy = $round->startBy();

        // A task that takes long is current from the day it should be started.
        if ($day->isAfter($today) && $startBy !== null && !$startBy->isAfter($today)) {
            return self::Today;
        }

        return self::ofDay($day, $today);
    }

    // A week runs from Monday to Sunday.
    public static function ofDay(Day $day, Day $today): self
    {
        $sunday = $today;

        while ($sunday->weekday() !== Weekday::Sunday) {
            $sunday = $sunday->plusDays(1);
        }

        return match (true) {
            $day->isBefore($today) => self::Overdue,
            $day->equals($today) => self::Today,
            $day->equals($today->plusDays(1)) => self::Tomorrow,
            !$day->isAfter($sunday) => self::ThisWeek,
            !$day->isAfter($sunday->plusDays(7)) => self::NextWeek,
            default => self::Later,
        };
    }
}
