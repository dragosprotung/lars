<?php

declare(strict_types=1);

namespace Lares\Tasks\Model;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Psl\DateTime\Timestamp;

/**
 * One step of a round: a title, maybe a person and a day of its own, and open or done.
 * Its day is kept in one of two ways. On a repeating task as days before the round's date, so it moves with every round;
 * on a one-off task as the day that was picked, which stays when the task's date changes.
 */
final class Step
{
    public const int TITLE_MAX_LENGTH = 200;

    private string $id;
    private ?string $person;
    private ?Day $day = null;
    private ?int $daysBefore = null;
    private ?string $doneBy = null;
    private ?string $tickedBy = null;
    private ?int $doneAt = null;

    /**
     * @param non-empty-string $title
     */
    public function __construct(
        Step\Id $id,
        private Round $round,
        private int $position,
        private string $title,
        ?Person\Id $person,
        ?Day $day,
    ) {
        $this->id = $id->asString();
        $this->person = $person?->asString();
        $this->keep($day);
    }

    public function id(): Step\Id
    {
        return Step\Id::fromString($this->id);
    }

    public function round(): Round
    {
        return $this->round;
    }

    public function position(): int
    {
        return $this->position;
    }

    /**
     * @return non-empty-string
     */
    public function title(): string
    {
        return $this->title;
    }

    // Null: it follows its round's people.
    public function person(): ?Person\Id
    {
        return $this->person === null ? null : Person\Id::fromString($this->person);
    }

    // Null: it follows its round's date.
    public function day(): ?Day
    {
        if ($this->daysBefore === null) {
            return $this->day;
        }

        return $this->round->day()?->plusDays(-$this->daysBefore);
    }

    public function isDone(): bool
    {
        return $this->doneAt !== null;
    }

    // Who did it.
    public function doneBy(): ?Person\Id
    {
        return $this->doneBy === null ? null : Person\Id::fromString($this->doneBy);
    }

    // Who ticked it.
    public function tickedBy(): ?Person\Id
    {
        return $this->tickedBy === null ? null : Person\Id::fromString($this->tickedBy);
    }

    public function doneAt(): ?Timestamp
    {
        return $this->doneAt === null ? null : Timestamp::fromParts($this->doneAt);
    }

    /**
     * @param non-empty-string $title
     */
    public function change(string $title, ?Person\Id $person, ?Day $day): void
    {
        $this->title = $title;
        $this->person = $person?->asString();
        $this->keep($day);
    }

    public function moveTo(int $position): void
    {
        $this->position = $position;
    }

    public function tick(Person\Id $who, Person\Id $by, Timestamp $now): void
    {
        $this->doneBy = $who->asString();
        $this->tickedBy = $by->asString();
        $this->doneAt = $now->getSeconds();
    }

    public function untick(): void
    {
        $this->doneBy = null;
        $this->tickedBy = null;
        $this->doneAt = null;
    }

    // Its day in the way its round's task asks for, when that has changed.
    public function keepItsDay(): void
    {
        $this->keep($this->day());
    }

    // The same step for another round: open, and with its day counted from that round's date.
    public function copyInto(Round $round): self
    {
        $copy = new self(Step\Id::generate(), $round, $this->position, $this->title, $this->person(), null);
        $copy->day = $this->day;
        $copy->daysBefore = $this->daysBefore;

        return $copy;
    }

    private function keep(?Day $day): void
    {
        $of = $this->round->day();

        if ($day !== null && $of !== null && $this->round->repeats()) {
            $this->day = null;
            $this->daysBefore = $day->daysUntil($of);

            return;
        }

        $this->day = $day;
        $this->daysBefore = null;
    }
}
