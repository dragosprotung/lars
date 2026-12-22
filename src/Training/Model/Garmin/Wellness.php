<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Wellness\Readings;
use Psl\DateTime\Timestamp;

// How an athlete was on one day, as Garmin has it. A later look at the same day takes the place of the earlier one.
final class Wellness
{
    private string $athlete;
    // Text and not a day, since Doctrine's keys are text.
    private string $day;
    private int $readAt;
    private Readings $readings;

    public function __construct(Person\Id $athlete, Day $day, Readings $readings, Timestamp $now)
    {
        $this->athlete = $athlete->asString();
        $this->day = $day->asString();
        $this->takeOver($readings, $now);
    }

    public function athlete(): Person\Id
    {
        return Person\Id::fromString($this->athlete);
    }

    public function day(): Day
    {
        return Day::fromString($this->day);
    }

    public function readings(): Readings
    {
        return $this->readings;
    }

    public function readAt(): Timestamp
    {
        return Timestamp::fromParts($this->readAt);
    }

    public function takeOver(Readings $readings, Timestamp $now): void
    {
        $this->readings = $readings;
        $this->readAt = $now->getSeconds();
    }
}
