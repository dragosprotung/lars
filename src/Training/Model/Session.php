<?php

declare(strict_types=1);

namespace Lares\Training\Model;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Session\Amount;
use Lares\Training\Model\Session\Definition;
use Lares\Training\Model\Session\Done;
use Lares\Training\Model\Session\GarminWorkout;
use Lares\Training\Model\Session\ZwiftWorkout;

/**
 * One session of a season on its day. Whether it was done is seen from Garmin's activities;
 * only what Garmin does not know, or what was left out on purpose, is said here.
 */
final class Session
{
    public const int TITLE_MAX_LENGTH = 200;

    private string $id;
    private string $season;
    private Sport $sport;
    private string $title;
    private ?float $plannedMinutes;
    private ?float $plannedKm;
    private ?int $garminWorkout;

    /** @var null|non-empty-string */
    private ?string $zwiftWorkout;

    private string $zwiftUrl;
    private string $notes;
    private ?float $doneMinutes = null;
    private ?float $doneKm = null;
    private ?int $doneHeartRate = null;
    private ?int $doneActivity = null;
    private bool $skipped = false;

    /**
     * @param int $position Its place among the sessions of its day: Garmin's activities are matched to them in that order.
     */
    public function __construct(
        Session\Id $id,
        Season\Id $season,
        private Day $day,
        private int $position,
        Definition $definition,
    ) {
        $this->id = $id->asString();
        $this->season = $season->asString();
        $this->change($definition);
    }

    public function id(): Session\Id
    {
        return Session\Id::fromString($this->id);
    }

    public function season(): Season\Id
    {
        return Season\Id::fromString($this->season);
    }

    public function day(): Day
    {
        return $this->day;
    }

    public function position(): int
    {
        return $this->position;
    }

    public function moveTo(Day $day, int $position): void
    {
        $this->day = $day;
        $this->position = $position;
    }

    public function definition(): Definition
    {
        return new Definition(
            $this->sport,
            $this->title,
            $this->plannedMinutes === null ? null : new Amount($this->plannedMinutes, $this->plannedKm),
            match (true) {
                $this->garminWorkout !== null => new GarminWorkout($this->garminWorkout),
                $this->zwiftWorkout !== null => new ZwiftWorkout($this->zwiftWorkout, $this->zwiftUrl),
                default => null,
            },
            $this->notes,
        );
    }

    public function change(Definition $definition): void
    {
        $workout = $definition->workout;

        $this->sport = $definition->sport;
        $this->title = $definition->title;
        $this->plannedMinutes = $definition->planned?->minutes;
        $this->plannedKm = $definition->planned?->km;
        $this->garminWorkout = $workout instanceof GarminWorkout ? $workout->id : null;
        $this->zwiftWorkout = $workout instanceof ZwiftWorkout ? $workout->name : null;
        $this->zwiftUrl = $workout instanceof ZwiftWorkout ? $workout->url : '';
        $this->notes = $definition->notes;
    }

    public function done(): ?Done
    {
        return $this->doneMinutes === null
            ? null
            : new Done(new Amount($this->doneMinutes, $this->doneKm), $this->doneHeartRate, $this->doneActivity);
    }

    public function isSkipped(): bool
    {
        return $this->skipped;
    }

    public function complete(Done $done): void
    {
        $this->say($done, skipped: false);
    }

    public function skip(): void
    {
        $this->say(null, skipped: true);
    }

    // Nothing is said by hand any more: Garmin's activities tell again whether it was done.
    public function leaveOpen(): void
    {
        $this->say(null, skipped: false);
    }

    // Both at once, so a session is never done and skipped.
    private function say(?Done $done, bool $skipped): void
    {
        $this->doneMinutes = $done?->amount->minutes;
        $this->doneKm = $done?->amount->km;
        $this->doneHeartRate = $done?->heartRate;
        $this->doneActivity = $done?->activity;
        $this->skipped = $skipped;
    }
}
