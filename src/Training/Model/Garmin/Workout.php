<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Workout\Content;
use Lares\Training\Model\Garmin\Workout\Step;

/**
 * A copy of a workout in Garmin that a session is done by, kept under Garmin's own id.
 * One that is removed from Garmin keeps its last copy, for the sessions that were done by it.
 */
final class Workout
{
    private string $athlete;
    private string $name;
    private string $sport;
    private string $updated;
    private string $description;
    private ?float $metres;
    private ?float $seconds;
    private ?float $poolMetres;

    /** @var list<Step> */
    private array $steps;

    private ?Day $removed;

    public function __construct(
        private int $id,
        Person\Id $athlete,
        Content $content,
    ) {
        $this->athlete = $athlete->asString();
        $this->takeOver($content);
    }

    public function id(): int
    {
        return $this->id;
    }

    public function athlete(): Person\Id
    {
        return Person\Id::fromString($this->athlete);
    }

    public function content(): Content
    {
        return new Content(
            $this->name,
            $this->sport,
            $this->updated,
            $this->steps,
            $this->description,
            $this->metres,
            $this->seconds,
            $this->poolMetres,
        );
    }

    // It is in Garmin, and this is what it is there.
    public function takeOver(Content $content): void
    {
        $this->name = $content->name;
        $this->sport = $content->sport;
        $this->updated = $content->updated;
        $this->steps = $content->steps;
        $this->description = $content->description;
        $this->metres = $content->metres;
        $this->seconds = $content->seconds;
        $this->poolMetres = $content->poolMetres;
        $this->removed = null;
    }

    // The day it was first missed in Garmin.
    public function removed(): ?Day
    {
        return $this->removed;
    }

    public function miss(Day $day): void
    {
        $this->removed ??= $day;
    }
}
