<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin;

use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Activity\Effort;
use Lares\Training\Model\Garmin\Activity\Kind;
use Lares\Training\Model\Sport;

// An activity as Garmin has it, kept under Garmin's own id. Lares never changes one, only takes it over anew.
final class Activity
{
    private string $athlete;
    private string $type;
    private Sport $sport;
    private string $name;
    private bool $race;
    private float $minutes;
    private ?float $km;
    private ?int $heartRate;
    private ?float $load;

    /**
     * @param null|ClockTime $start When it began, where it took place.
     */
    public function __construct(
        private int $id,
        Person\Id $athlete,
        private Day $day,
        private ?ClockTime $start,
        Kind $kind,
        Effort $effort,
    ) {
        $this->athlete = $athlete->asString();
        $this->takeOver($day, $start, $kind, $effort);
    }

    public function id(): int
    {
        return $this->id;
    }

    public function athlete(): Person\Id
    {
        return Person\Id::fromString($this->athlete);
    }

    public function day(): Day
    {
        return $this->day;
    }

    public function start(): ?ClockTime
    {
        return $this->start;
    }

    public function kind(): Kind
    {
        return new Kind($this->type, $this->sport, $this->name, $this->race);
    }

    public function effort(): Effort
    {
        return new Effort($this->minutes, $this->km, $this->heartRate, $this->load);
    }

    public function takeOver(Day $day, ?ClockTime $start, Kind $kind, Effort $effort): void
    {
        $this->day = $day;
        $this->start = $start;
        $this->type = $kind->type;
        $this->sport = $kind->sport;
        $this->name = $kind->name;
        $this->race = $kind->race;
        $this->minutes = $effort->minutes;
        $this->km = $effort->km;
        $this->heartRate = $effort->heartRate;
        $this->load = $effort->load;
    }
}
