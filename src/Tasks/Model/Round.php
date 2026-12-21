<?php

declare(strict_types=1);

namespace Lares\Tasks\Model;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Round\Tick;
use Lares\Tasks\Model\Task\Refused;
use Lares\Tasks\Model\Task\Sharing;
use Psl\DateTime\Duration;
use Psl\DateTime\Timestamp;
use Psl\Iter;
use Psl\Math;
use Psl\Vec;

/**
 * One time a task has to be done: its date, its state, who it is for this time, its own steps, and who did it.
 * A round is a part of its task and is changed only through it: the task decides what is allowed and writes the log.
 */
final class Round
{
    private const int HOURS_A_REMINDER_IS_WORTH = 12;

    private string $id;
    private State $state = State::Open;
    private ?int $startedAt = null;
    private ?string $reason = null;
    private ?Day $checkAgain = null;
    private ?string $delegate = null;
    private ?int $endedAt = null;
    private int $createdAt;

    private int $remindedUntil;

    /** @var Collection<int, Step> */
    private Collection $steps;

    /** @var Collection<int, Tick> */
    private Collection $ticks;

    public function __construct(
        Round\Id $id,
        private Task $task,
        private ?Day $day,
        private ?ClockTime $time,
        Timestamp $now,
    ) {
        $this->id = $id->asString();
        $this->createdAt = $now->getSeconds();
        $this->remindedUntil = $now->getSeconds();
        $this->steps = new ArrayCollection();
        $this->ticks = new ArrayCollection();
    }

    public function id(): Round\Id
    {
        return Round\Id::fromString($this->id);
    }

    public function task(): Task
    {
        return $this->task;
    }

    public function day(): ?Day
    {
        return $this->day;
    }

    public function time(): ?ClockTime
    {
        return $this->time;
    }

    public function state(): State
    {
        return $this->state;
    }

    public function isEnded(): bool
    {
        return $this->state->isAnEnd();
    }

    public function repeats(): bool
    {
        return $this->task->repeats();
    }

    public function createdAt(): Timestamp
    {
        return Timestamp::fromParts($this->createdAt);
    }

    // Since when it is in progress.
    /**
     * What it has to say now and has not said yet. What it should have said long ago is let go:
     * a reminder that comes half a day late, after the server was away, says nothing useful any more.
     *
     * @return list<Reminder>
     */
    public function remindersOwed(Timestamp $now): array
    {
        $said = Timestamp::fromParts($this->remindedUntil);
        $worth = $now->minus(Duration::hours(self::HOURS_A_REMINDER_IS_WORTH));

        return Reminder::of($this, $said->after($worth) ? $said : $worth, $now);
    }

    // Everything up to that moment is said.
    public function reminded(Timestamp $until): void
    {
        $this->remindedUntil = Math\maxva($this->remindedUntil, $until->getSeconds());
    }

    public function startedAt(): ?Timestamp
    {
        return $this->startedAt === null ? null : Timestamp::fromParts($this->startedAt);
    }

    // What it is waiting for.
    public function reason(): ?string
    {
        return $this->reason;
    }

    // The day to look at a waiting round again.
    public function checkAgain(): ?Day
    {
        return $this->checkAgain;
    }

    public function endedAt(): ?Timestamp
    {
        return $this->endedAt === null ? null : Timestamp::fromParts($this->endedAt);
    }

    // The one person this round was handed to, whoever the task's people are.
    public function delegate(): ?Person\Id
    {
        return $this->delegate === null ? null : Person\Id::fromString($this->delegate);
    }

    /**
     * Who this round is for. Nobody means anyone.
     *
     * @return list<Person\Id>
     */
    public function people(): array
    {
        $delegate = $this->delegate();

        return $delegate === null ? $this->task->people() : [$delegate];
    }

    /**
     * @return list<Tick>
     */
    public function ticks(): array
    {
        return Vec\values($this->ticks);
    }

    /**
     * Who of its people has not done it yet, while it is not ended.
     *
     * @return list<Person\Id>
     */
    public function stillToTick(): array
    {
        if ($this->isEnded()) {
            return [];
        }

        return Vec\filter($this->people(), fn(Person\Id $person): bool => $this->tickOf($person) === null);
    }

    /**
     * @return list<Step>
     */
    public function steps(): array
    {
        return Vec\sort_by(Vec\values($this->steps), static fn(Step $step): int => $step->position());
    }

    /**
     * @throws Refused
     */
    public function step(Step\Id $id): Step
    {
        foreach ($this->steps as $step) {
            if ($step->id()->equals($id)) {
                return $step;
            }
        }

        throw Refused::noSuchStep();
    }

    // Whether it has steps and every one of them is done: the moment to offer completing it.
    public function stepsAllDone(): bool
    {
        return !$this->steps->isEmpty() && Iter\all($this->steps, static fn(Step $step): bool => $step->isDone());
    }

    // With a time, once that time has passed; without one, from the next day. A round without a date is never overdue.
    public function isOverdue(Timestamp $now): bool
    {
        if ($this->isEnded() || $this->day === null) {
            return false;
        }

        if ($this->time !== null) {
            return $now->after($this->day->at($this->time));
        }

        return Day::containing($now)->isAfter($this->day);
    }

    // The day a task that takes long should be started, from which its round is current. Null when it does not take long.
    public function startBy(): ?Day
    {
        $takes = $this->task->takesDays();

        return $takes === null ? null : $this->day?->plusDays(-$takes);
    }

    public function start(Timestamp $now): void
    {
        $this->leave();
        $this->state = State::InProgress;
        $this->startedAt = $now->getSeconds();
    }

    public function wait(string $reason, ?Day $checkAgain): void
    {
        $this->leave();
        $this->state = State::Waiting;
        $this->reason = $reason === '' ? null : $reason;
        $this->checkAgain = $checkAgain;
    }

    public function putBack(): void
    {
        $this->leave();
        $this->state = State::Open;
    }

    public function end(State $state, Timestamp $now): void
    {
        $this->leave();
        $this->state = $state;
        $this->endedAt = $now->getSeconds();
    }

    // Open again. A round that was done loses the tick that ended it, and keeps the ones before.
    public function reopen(): void
    {
        if ($this->state === State::Done) {
            $last = Iter\last($this->ticks);

            if ($last !== null) {
                $this->ticks->removeElement($last);
            }
        }

        $this->state = State::Open;
        $this->endedAt = null;
    }

    public function delegateTo(?Person\Id $person): void
    {
        $this->delegate = $person?->asString();
    }

    public function moveTo(?Day $day, ?ClockTime $time): void
    {
        $this->day = $day;
        $this->time = $time;
    }

    /**
     * @return bool Whether that was the last tick it needed.
     *
     * @throws Refused
     */
    public function tick(Person\Id $who, Person\Id $by, Timestamp $now, Day $on, string $note): bool
    {
        if ($this->tickOf($who) !== null) {
            throw Refused::alreadyTicked();
        }

        $everyone = $this->needsEveryone();

        if ($everyone && !Iter\any($this->people(), static fn(Person\Id $person): bool => $person->equals($who))) {
            throw Refused::notOneOfItsPeople();
        }

        $this->ticks->add(new Tick(Tick\Id::generate(), $this, $who, $by, $now, $on, $note));

        return !$everyone || $this->stillToTick() === [];
    }

    /**
     * @throws Refused
     */
    public function untick(Person\Id $who): void
    {
        $this->ticks->removeElement($this->tickOf($who) ?? throw Refused::notTicked());
    }

    /**
     * @param non-empty-string $title
     */
    public function addStep(Step\Id $id, string $title, ?Person\Id $person, ?Day $day): void
    {
        $this->steps->add(new Step($id, $this, $this->steps->count(), $title, $person, $day));
    }

    /**
     * @throws Refused
     */
    public function removeStep(Step\Id $id): void
    {
        $this->steps->removeElement($this->step($id));
        $this->arrangeSteps();
    }

    // The steps named come first, in that order; the rest follow in the order they had.
    public function arrangeSteps(Step\Id ...$first): void
    {
        $first = Vec\values($first);
        $rank = static function (Step $step) use ($first): int {
            foreach ($first as $place => $id) {
                if ($step->id()->equals($id)) {
                    return $place;
                }
            }

            return Iter\count($first) + $step->position();
        };

        foreach (Vec\sort_by(Vec\values($this->steps), $rank) as $position => $step) {
            $step->moveTo($position);
        }
    }

    // Its task started or stopped repeating, and a step's day is kept differently then.
    public function keepStepsDays(): void
    {
        foreach ($this->steps as $step) {
            $step->keepItsDay();
        }
    }

    public function copyStepsInto(self $round): void
    {
        foreach ($this->steps() as $step) {
            $round->steps->add($step->copyInto($round));
        }
    }

    // The round after this one: at the same time of day, with the same steps, all open.
    public function followedOn(Day $day, Timestamp $now): self
    {
        $next = new self(Round\Id::generate(), $this->task, $day, $this->time, $now);
        $this->copyStepsInto($next);

        return $next;
    }

    // Shared as all, each of its people has to do it. Handed to one person, it is that person's alone.
    public function needsEveryone(): bool
    {
        return (
            $this->delegate === null
            && $this->task->sharing() === Sharing::All
            && Iter\count($this->task->people()) > 1
        );
    }

    public function tickOf(Person\Id $person): ?Tick
    {
        foreach ($this->ticks as $tick) {
            if ($tick->person()->equals($person)) {
                return $tick;
            }
        }

        return null;
    }

    // What belongs to the state it had goes with it.
    private function leave(): void
    {
        $this->startedAt = null;
        $this->reason = null;
        $this->checkAgain = null;
    }
}
