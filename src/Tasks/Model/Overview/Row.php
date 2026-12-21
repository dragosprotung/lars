<?php

declare(strict_types=1);

namespace Lares\Tasks\Model\Overview;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Priority;
use Psl\DateTime\Timestamp;
use Psl\Str;

// One line of the overview: a round to do, or one step of it that has a day of its own.
final readonly class Row
{
    /**
     * @param null|Step $step The step this line is, when it is not the round itself.
     * @param null|Day $day The day it is listed by: the step's own, or the round's.
     * @param bool $late Whether that day, or its time, has passed.
     * @param bool $done Whether it is listed as done today, and no longer as to do.
     */
    public function __construct(
        public Round $round,
        public ?Step $step,
        public Kind $kind,
        public ?Day $day,
        public bool $late,
        public bool $done = false,
    ) {}

    /**
     * @return list<self> The open steps of a round that have a day of their own, each on that day.
     */
    public static function ofSteps(Round $round, Day $today): array
    {
        $rows = [];

        foreach ($round->steps() as $step) {
            $day = $step->day();

            if ($step->isDone() || $day === null) {
                continue;
            }

            $rows[] = new self($round, $step, Kind::ofDay($day, $today), $day, $day->isBefore($today));
        }

        return $rows;
    }

    /**
     * The row of a round that has not ended, as that person sees it. Null lists it for everyone.
     * Someone who has done their part of a round that needs everyone sees it as done on that day, and not at all after.
     *
     * @return list<self> One row, or none.
     */
    public static function ofOpen(Round $round, ?Person\Id $viewer, Timestamp $now): array
    {
        $today = Day::containing($now);
        $tick = $viewer === null ? null : $round->tickOf($viewer);

        if ($tick === null) {
            return [new self($round, null, Kind::ofRound($round, $today), $round->day(), $round->isOverdue($now))];
        }

        return (
            Day::containing($tick->at())->equals($today)
                ? [new self($round, null, Kind::Today, $round->day(), late: false, done: true)]
                : []
        );
    }

    public function task(): Task
    {
        return $this->round->task();
    }

    /**
     * @return non-empty-string
     */
    public function title(): string
    {
        return $this->step?->title() ?? $this->task()->definition()->title;
    }

    /**
     * Whose it is. Nobody means anyone.
     *
     * @return list<Person\Id>
     */
    public function people(): array
    {
        $person = $this->step?->person();

        return $person === null ? $this->round->people() : [$person];
    }

    /**
     * Where it stands in its group: what is to do before what is done, then by day, by time (none last),
     * by priority and by title.
     *
     * @return list<int|string>
     */
    public function place(): array
    {
        return [
            $this->done ? 1 : 0,
            $this->day?->asString() ?? '9999-99-99',
            ($this->step === null ? $this->round->time()?->asString() : null) ?? '99:99',
            match ($this->task()->definition()->priority) {
                Priority::High => 0,
                Priority::Medium => 1,
                Priority::Low => 2,
                Priority::None => 3,
            },
            Str\lowercase($this->title()),
        ];
    }

    // A task that takes long, listed under today because it should be started by now, although it is due later.
    public function isToStart(Day $today): bool
    {
        return (
            $this->step === null
            && $this->kind === Kind::Today
            && $this->round->state() !== State::Waiting
            && $this->day?->isAfter($today) === true
        );
    }

    // A waiting round whose day to look at it again has come.
    public function isToCheckAgain(): bool
    {
        return $this->step === null && $this->kind === Kind::Today && $this->round->state() === State::Waiting;
    }
}
