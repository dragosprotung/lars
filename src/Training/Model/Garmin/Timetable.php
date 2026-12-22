<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin;

use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Psl\DateTime\Timestamp;

// When Garmin is asked by itself: twice a day, on the house's clocks.
final readonly class Timetable
{
    // The last of these moments that has come. What was due while Lares was away is due still.
    public static function lastDue(Timestamp $now): Timestamp
    {
        $today = Day::containing($now);

        foreach ([$today->at(ClockTime::of(23, 0)), $today->at(ClockTime::of(8, 30))] as $moment) {
            if (!$moment->after($now)) {
                return $moment;
            }
        }

        return $today->plusDays(-1)->at(ClockTime::of(23, 0));
    }
}
