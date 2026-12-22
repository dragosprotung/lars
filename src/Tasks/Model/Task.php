<?php

declare(strict_types=1);

namespace Lares\Tasks\Model;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Task\Action;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Model\Task\Entry;
use Lares\Tasks\Model\Task\Priority;
use Lares\Tasks\Model\Task\Refused;
use Lares\Tasks\Model\Task\Reminders;
use Lares\Tasks\Model\Task\Sharing;
use Psl\DateTime\Timestamp;
use Psl\Dict;
use Psl\Vec;

/**
 * Something to do, once or again and again. The task is what it is; a round is one time it has to be done.
 * Only one round is open at a time and none is made ahead: ending a round of a repeating task makes the next.
 * Everything that happens to a task or to one of its rounds is asked of the task, which also writes it into its log.
 */
final class Task
{
    public const int TITLE_MAX_LENGTH = 200;

    private string $id;

    /** @var non-empty-string */
    private string $title;

    private string $notes;
    private Priority $priority;
    private Sharing $sharing;

    /** @var list<string> */
    private array $people;

    /** @var list<string> */
    private array $tags;

    private ?Repeat $repeat;

    /** @var null|int<1, max> */
    private ?int $takesDays;

    private Reminders $reminders;
    private int $createdAt;

    // The latest round: the open one, or the last one of a task that has ended.
    private Round $round;

    /** @var Collection<int, Round> */
    private Collection $rounds;

    /** @var Collection<int, Entry> */
    private Collection $log;

    /**
     * @throws Refused
     */
    public function __construct(
        Task\Id $id,
        Definition $definition,
        ?Day $day,
        ?ClockTime $time,
        Person\Id $by,
        Timestamp $now,
    ) {
        self::fits($definition->repeat, $day, $time);

        $this->id = $id->asString();
        $this->createdAt = $now->getSeconds();
        $this->title = $definition->title;
        $this->notes = $definition->notes;
        $this->priority = $definition->priority;
        $this->sharing = $definition->sharing;
        $this->people = Vec\map($definition->people, static fn(Person\Id $person): string => $person->asString());
        $this->tags = Vec\map($definition->tags, static fn(Tag\Id $tag): string => $tag->asString());
        $this->repeat = $day === null ? null : $definition->repeat?->from($day);
        $this->takesDays = $definition->takesDays;
        $this->reminders = new Reminders();
        $this->rounds = new ArrayCollection();
        $this->log = new ArrayCollection();
        $this->round = new Round(Round\Id::generate(), $this, $day, $time, $now);
        $this->rounds->add($this->round);
        $this->recordOfTheTask(Action::Added, $by, $now);
    }

    public function id(): Task\Id
    {
        return Task\Id::fromString($this->id);
    }

    public function definition(): Definition
    {
        return new Definition(
            $this->title,
            $this->notes,
            $this->priority,
            $this->people(),
            $this->sharing,
            Vec\map($this->tags, Tag\Id::fromString(...)),
            $this->repeat,
            $this->takesDays,
        );
    }

    /**
     * @return list<Person\Id>
     */
    public function people(): array
    {
        return Vec\map($this->people, Person\Id::fromString(...));
    }

    public function sharing(): Sharing
    {
        return $this->sharing;
    }

    public function repeats(): bool
    {
        return $this->repeat !== null;
    }

    /**
     * @return null|int<1, max>
     */
    public function takesDays(): ?int
    {
        return $this->takesDays;
    }

    public function reminders(): Reminders
    {
        return $this->reminders;
    }

    public function createdAt(): Timestamp
    {
        return Timestamp::fromParts($this->createdAt);
    }

    // The latest round: the open one, or the last one of a task that has ended.
    public function round(): Round
    {
        return $this->round;
    }

    /**
     * @return list<Round> From the first to the latest.
     */
    public function rounds(): array
    {
        return Vec\values($this->rounds);
    }

    /**
     * @return list<Entry> From the first to the latest.
     */
    public function log(): array
    {
        return Vec\values($this->log);
    }

    // No round is open: a one-off task that is done or closed, or a series that was closed.
    public function isEnded(): bool
    {
        return $this->round->isEnded();
    }

    /**
     * A rule that stays the same goes on counting from where it did; a new one counts from the open round's date.
     *
     * @throws Refused
     */
    public function edit(Definition $definition, Person\Id $by, Timestamp $now): void
    {
        $day = $this->round->day();
        self::fits($definition->repeat, $day, $this->round->time());

        // Saved as it was: nothing happened, and the history says nothing.
        if ($this->definition()->isSameAs($definition)) {
            return;
        }

        $repeated = $this->repeats();

        $this->title = $definition->title;
        $this->notes = $definition->notes;
        $this->priority = $definition->priority;
        $this->sharing = $definition->sharing;
        $this->people = Vec\map($definition->people, static fn(Person\Id $person): string => $person->asString());
        $this->tags = Vec\map($definition->tags, static fn(Tag\Id $tag): string => $tag->asString());
        $this->takesDays = $definition->takesDays;
        $this->repeat = match (true) {
            $definition->repeat === null, $day === null => null,
            $this->repeat?->isSameRuleAs($definition->repeat) === true => $this->repeat,
            default => $definition->repeat->from($day),
        };

        if ($repeated !== $this->repeats()) {
            $this->round->keepStepsDays();
        }

        $this->recordOfTheTask(Action::Edited, $by, $now);
    }

    /**
     * What its round has to say now and has not said yet.
     *
     * @return list<Reminder>
     */
    public function remindersOwed(Timestamp $now): array
    {
        return $this->round->remindersOwed($now);
    }

    // Its reminders up to that moment were sent: none of them is owed again.
    public function reminded(Timestamp $until): void
    {
        $this->round->reminded($until);
    }

    public function remind(Reminders $reminders): void
    {
        $this->reminders = $reminders;
    }

    // The tag is gone, from this task too.
    public function untag(Tag\Id $tag): void
    {
        $this->tags = Vec\filter($this->tags, static fn(string $one): bool => $one !== $tag->asString());
    }

    /**
     * Another date for the open round. A repeating task goes on from there: its rule counts from the new date.
     *
     * @throws Refused
     */
    public function reschedule(?Day $day, ?ClockTime $time, Person\Id $by, Timestamp $now): void
    {
        $round = $this->open();
        self::fits($this->repeat, $day, $time);

        $from = self::written($round->day(), $round->time());
        $round->moveTo($day, $time);

        if ($day !== null) {
            $this->repeat = $this->repeat?->from($day);
        }

        $this->record(Action::Rescheduled, $by, $now, ['from' => $from, 'to' => self::written($day, $time)]);
    }

    /**
     * @throws Refused
     */
    public function start(Person\Id $by, Timestamp $now): void
    {
        $round = $this->open();

        if ($round->state() === State::InProgress) {
            return;
        }

        $round->start($now);
        $this->record(Action::Started, $by, $now);
    }

    /**
     * @param string $reason What it is waiting for, if that is worth a line.
     * @param null|Day $checkAgain The day to look at it again.
     *
     * @throws Refused
     */
    public function wait(Person\Id $by, Timestamp $now, string $reason = '', ?Day $checkAgain = null): void
    {
        $this->open()->wait($reason, $checkAgain);
        $this->record(Action::Waiting, $by, $now, [
            'reason' => $reason,
            'checkAgain' => $checkAgain?->asString() ?? '',
        ]);
    }

    /**
     * No longer in progress, no longer waiting: simply open again.
     *
     * @throws Refused
     */
    public function putBack(Person\Id $by, Timestamp $now): void
    {
        $round = $this->open();

        if ($round->state() === State::Open) {
            return;
        }

        $round->putBack();
        $this->record(Action::PutBack, $by, $now);
    }

    /**
     * Hands the open round to one person, who need not be one of the task's. Null gives it back to the task's people.
     * The task's people stay as they are, and the next round is theirs again.
     *
     * @throws Refused
     */
    public function delegate(?Person\Id $to, Person\Id $by, Timestamp $now): void
    {
        $round = $this->open();
        $from = $round->delegate();
        $round->delegateTo($to);

        $this->record(Action::Delegated, $by, $now, [
            'from' => $from?->asString() ?? '',
            'to' => $to?->asString() ?? '',
        ]);
    }

    /**
     * Someone did the open round. Shared as all, the round is done with the last person's tick; otherwise with this one.
     *
     * @param Person\Id $who Who did it.
     * @param Person\Id $by Who ticked it: someone else when one ticks for another.
     * @param null|Day $on The day it was done, when that was not today.
     *
     * @throws Refused
     */
    public function complete(Person\Id $who, Person\Id $by, Timestamp $now, ?Day $on = null, string $note = ''): void
    {
        $round = $this->open();
        $on ??= Day::containing($now);
        $details = ['person' => $who->asString(), 'on' => $on->asString(), 'note' => $note];

        if (!$round->tick($who, $by, $now, $on, $note)) {
            $this->record(Action::Ticked, $by, $now, $details);

            return;
        }

        $round->end(State::Done, $now);
        $this->record(Action::Done, $by, $now, $details);
        $this->follow($round, $on, $now);
    }

    /**
     * One person's tick is taken back, while the round is still open.
     *
     * @throws Refused
     */
    public function takeBack(Person\Id $who, Person\Id $by, Timestamp $now): void
    {
        $this->open()->untick($who);
        $this->record(Action::TickTakenBack, $by, $now, ['person' => $who->asString()]);
    }

    /**
     * Leaves this round of a repeating task out: the next one comes as if it had been done late.
     *
     * @throws Refused
     */
    public function skip(Person\Id $by, Timestamp $now): void
    {
        $round = $this->open();

        if ($this->repeat === null) {
            throw Refused::notRepeating();
        }

        $round->end(State::Skipped, $now);
        $this->record(Action::Skipped, $by, $now);
        $this->follow($round, null, $now);
    }

    /**
     * Not done and no longer needed: a one-off task ends, and so does a whole series. No round follows.
     *
     * @throws Refused
     */
    public function close(Person\Id $by, Timestamp $now): void
    {
        $this->open()->end(State::Closed, $now);
        $this->record(Action::Closed, $by, $now);
    }

    /**
     * A task that has ended is open again. Only its latest round can be: any other already has one after it.
     *
     * @throws Refused
     */
    public function reopen(Person\Id $by, Timestamp $now): void
    {
        if (!$this->round->isEnded()) {
            throw Refused::notEnded();
        }

        $this->round->reopen();
        $this->record(Action::Reopened, $by, $now);
    }

    /**
     * @param non-empty-string $title
     * @param null|Person\Id $person Null: the step follows the round's people.
     * @param null|Day $day Null: the step follows the round's date.
     *
     * @throws Refused
     */
    public function addStep(Step\Id $step, string $title, ?Person\Id $person = null, ?Day $day = null): void
    {
        $this->open()->addStep($step, $title, $person, $day);
    }

    /**
     * @param non-empty-string $title
     *
     * @throws Refused
     */
    public function changeStep(Step\Id $step, string $title, ?Person\Id $person = null, ?Day $day = null): void
    {
        $this->open()->step($step)->change($title, $person, $day);
    }

    /**
     * @throws Refused
     */
    public function removeStep(Step\Id $step): void
    {
        $this->open()->removeStep($step);
    }

    /**
     * The steps named come first, in that order.
     *
     * @throws Refused
     */
    public function arrangeSteps(Step\Id ...$first): void
    {
        $this->open()->arrangeSteps(...$first);
    }

    /**
     * @throws Refused
     */
    public function tickStep(Step\Id $step, Person\Id $who, Person\Id $by, Timestamp $now): void
    {
        $step = $this->open()->step($step);

        if ($step->isDone()) {
            return;
        }

        $step->tick($who, $by, $now);
        $this->record(Action::StepDone, $by, $now, ['step' => $step->title(), 'person' => $who->asString()]);
    }

    /**
     * @throws Refused
     */
    public function untickStep(Step\Id $step, Person\Id $by, Timestamp $now): void
    {
        $step = $this->open()->step($step);

        if (!$step->isDone()) {
            return;
        }

        $step->untick();
        $this->record(Action::StepTakenBack, $by, $now, ['step' => $step->title()]);
    }

    // A new task with what this one is: one open round on this one's date, the same steps all open, and no history.
    public function cloneAs(Task\Id $id, Person\Id $by, Timestamp $now): self
    {
        $clone = new self($id, $this->definition(), $this->round->day(), $this->round->time(), $by, $now);
        $clone->repeat = $this->repeat;
        $clone->reminders = $this->reminders;
        $this->round->copyStepsInto($clone->round);
        $clone->log->clear();
        $clone->recordOfTheTask(Action::Cloned, $by, $now, ['from' => $this->id]);

        return $clone;
    }

    /**
     * @throws Refused
     */
    private function open(): Round
    {
        return $this->round->isEnded() ? throw Refused::ended() : $this->round;
    }

    /**
     * After a round that was done or skipped comes the next one, when the task repeats.
     * Counted from completion: the day it was done plus the interval, and the rule counts from that day from now on.
     * Otherwise: the rule's first day after the round's own date and after today, so what was missed is left out.
     *
     * @param null|Day $doneOn Null for a round that was skipped.
     */
    private function follow(Round $ended, ?Day $doneOn, Timestamp $now): void
    {
        $due = $ended->day();

        if ($this->repeat === null || $due === null) {
            return;
        }

        if ($doneOn !== null && $this->repeat->countsFromCompletion()) {
            $this->repeat = $this->repeat->from($doneOn);
        }

        $day = $this->repeat->after(
            $this->repeat->countsFromCompletion() && $doneOn !== null
                ? $doneOn
                : Day::later($due, Day::containing($now)),
        );

        $this->round = $ended->followedOn($day, $now);
        $this->rounds->add($this->round);
    }

    /**
     * A line about the latest round.
     *
     * @param array<string, string> $details Empty ones are left out.
     */
    private function record(Action $action, Person\Id $by, Timestamp $now, array $details = []): void
    {
        $this->write($this->round->id(), $action, $by, $now, $details);
    }

    /**
     * A line about the task as a whole.
     *
     * @param array<string, string> $details Empty ones are left out.
     */
    private function recordOfTheTask(Action $action, Person\Id $by, Timestamp $now, array $details = []): void
    {
        $this->write(null, $action, $by, $now, $details);
    }

    /**
     * @param array<string, string> $details
     */
    private function write(?Round\Id $round, Action $action, Person\Id $by, Timestamp $now, array $details): void
    {
        $this->log->add(
            new Entry(
                Entry\Id::generate(),
                $this,
                $round,
                $by,
                $now,
                $action,
                Dict\filter($details, static fn(string $detail): bool => $detail !== ''),
            ),
        );
    }

    /**
     * @throws Refused
     */
    private static function fits(?Repeat $repeat, ?Day $day, ?ClockTime $time): void
    {
        if ($day !== null) {
            return;
        }

        if ($repeat !== null) {
            throw Refused::repeatingNeedsADate();
        }

        if ($time !== null) {
            throw Refused::timeNeedsADate();
        }
    }

    private static function written(?Day $day, ?ClockTime $time): string
    {
        return match (true) {
            $day === null => '',
            $time === null => $day->asString(),
            default => $day->asString() . ' ' . $time->asString(),
        };
    }
}
