<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin;

use Lares\Core\Model\Person;
use Psl\DateTime\Duration;
use Psl\DateTime\Timestamp;

// How the copying of one part of an athlete's Garmin stands: when it last worked, and what kept it from working since.
final class Sync
{
    // After it failed it is tried again, but not at once.
    private const int MINUTES_BEFORE_ANOTHER_TRY = 30;

    private string $athlete;
    // The part's value, since Doctrine's keys are text.
    private string $part;
    private int $triedAt;
    private ?int $doneAt = null;
    private string $trouble = '';
    private string $detail = '';

    public function __construct(Person\Id $athlete, Part $part, Timestamp $now)
    {
        $this->athlete = $athlete->asString();
        $this->part = $part->value;
        $this->triedAt = $now->getSeconds();
    }

    public function athlete(): Person\Id
    {
        return Person\Id::fromString($this->athlete);
    }

    public function part(): Part
    {
        return Part::from($this->part);
    }

    public function doneAt(): ?Timestamp
    {
        return $this->doneAt === null ? null : Timestamp::fromParts($this->doneAt);
    }

    // The reason it did not work, by its name. Empty when all is well.
    public function trouble(): string
    {
        return $this->trouble;
    }

    // What the trouble is about, where it is about something: the workouts that are missing.
    public function detail(): string
    {
        return $this->detail;
    }

    public function done(Timestamp $now): void
    {
        $this->triedAt = $now->getSeconds();
        $this->doneAt = $now->getSeconds();
        $this->trouble = '';
        $this->detail = '';
    }

    public function failed(string $trouble, string $detail, Timestamp $now): void
    {
        $this->triedAt = $now->getSeconds();
        $this->trouble = $trouble;
        $this->detail = $detail;
    }

    // It was copied, and there is still something to say.
    public function doneBut(string $trouble, string $detail, Timestamp $now): void
    {
        $this->done($now);
        $this->trouble = $trouble;
        $this->detail = $detail;
    }

    /**
     * @param Timestamp $due When it was last to be done.
     */
    public function isOwed(Timestamp $due, Timestamp $now): bool
    {
        return (
            ($this->doneAt === null || $this->doneAt < $due->getSeconds())
            && (
                $this->triedAt < $due->getSeconds()
                || $this->triedAt <= $now->minus(Duration::minutes(self::MINUTES_BEFORE_ANOTHER_TRY))->getSeconds()
            )
        );
    }
}
