<?php

declare(strict_types=1);

namespace Lares\Training\Model;

use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Race\Aim;
use Lares\Training\Model\Race\Discipline;
use Lares\Training\Model\Race\Event;
use Lares\Training\Model\Race\Leg;
use Lares\Training\Model\Race\Priority;
use Lares\Training\Model\Race\Transition;

// A race of a season: the event, what it is for the athlete, its course, and whether they are signed up.
final class Race
{
    public const int NAME_MAX_LENGTH = 120;

    private string $id;
    private string $season;

    /** @var non-empty-string */
    private string $name;

    private Day $day;
    private Discipline $discipline;
    private string $distance;
    private string $location;
    private ?ClockTime $startTime;
    private bool $confirmed;
    private string $url;
    private Priority $priority;

    /** @var null|int<0, max> */
    private ?int $goalSeconds;

    private string $goal;

    /** @var list<Leg|Transition> */
    private array $course = [];

    private bool $signedUp = false;
    private ?Day $signUpFrom = null;
    private ?string $garminEvent = null;
    private string $result = '';
    private string $notes = '';

    public function __construct(Race\Id $id, Season\Id $season, Event $event, Aim $aim)
    {
        $this->id = $id->asString();
        $this->season = $season->asString();
        $this->change($event, $aim);
    }

    public function id(): Race\Id
    {
        return Race\Id::fromString($this->id);
    }

    public function season(): Season\Id
    {
        return Season\Id::fromString($this->season);
    }

    public function event(): Event
    {
        return new Event(
            $this->name,
            $this->day,
            $this->discipline,
            $this->distance,
            $this->location,
            $this->startTime,
            $this->confirmed,
            $this->url,
        );
    }

    public function aim(): Aim
    {
        return new Aim($this->priority, $this->goalSeconds, $this->goal);
    }

    public function change(Event $event, Aim $aim): void
    {
        $this->name = $event->name;
        $this->day = $event->day;
        $this->discipline = $event->discipline;
        $this->distance = $event->distance;
        $this->location = $event->location;
        $this->startTime = $event->start;
        $this->confirmed = $event->confirmed;
        $this->url = $event->url;
        $this->priority = $aim->priority;
        $this->goalSeconds = $aim->seconds;
        $this->goal = $aim->goal;
    }

    /**
     * @return list<Leg|Transition> In the order they are raced.
     */
    public function course(): array
    {
        return $this->course;
    }

    /**
     * @param list<Leg|Transition> $course
     */
    public function runOver(array $course): void
    {
        $this->course = $course;
    }

    public function isSignedUp(): bool
    {
        return $this->signedUp;
    }

    // The day from which signing up is brought to mind, until it is done.
    public function signUpFrom(): ?Day
    {
        return $this->signUpFrom;
    }

    public function signUp(): void
    {
        $this->signedUp = true;
    }

    public function notSignedUp(?Day $remindFrom): void
    {
        $this->signedUp = false;
        $this->signUpFrom = $remindFrom;
    }

    // Whether signing up is to be brought to mind on that day.
    public function asksToSignUp(Day $today): bool
    {
        return (
            !$this->signedUp
            && !$this->day->isBefore($today)
            && $this->signUpFrom !== null
            && !$this->signUpFrom->isAfter($today)
        );
    }

    // The event in Garmin's calendar that is this race.
    public function garminEvent(): ?string
    {
        return $this->garminEvent;
    }

    public function isGarminEvent(?string $event): void
    {
        $this->garminEvent = $event;
    }

    public function result(): string
    {
        return $this->result;
    }

    public function finishWith(string $result): void
    {
        $this->result = $result;
    }

    public function notes(): string
    {
        return $this->notes;
    }

    public function describe(string $notes): void
    {
        $this->notes = $notes;
    }
}
