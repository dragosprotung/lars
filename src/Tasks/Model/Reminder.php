<?php

declare(strict_types=1);

namespace Lares\Tasks\Model;

use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\House;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Reminder\Kind;
use Lares\Tasks\Model\Round\State;
use Psl\DateTime\Timestamp;
use Psl\Vec;

/**
 * One thing a round has to say to its people at one moment, as its task's settings have it.
 * A reminder is worked out from the round as it is, never kept: a round that was moved owes other ones.
 */
final readonly class Reminder
{
    /**
     * @param null|Step $step The step it is about, when it is not about the round itself.
     * @param list<Person\Id> $people Whom it is for. Nobody means everyone who can be reached.
     */
    private function __construct(
        public Round $round,
        public ?Step $step,
        public Kind $kind,
        public Timestamp $at,
        public array $people,
    ) {}

    /**
     * What a round has to say after one moment and up to another, the earliest first.
     * A round that has ended says nothing, and neither does one whose task has its reminders off.
     * A waiting round is silent but for the day it is to be looked at again.
     *
     * @return list<self>
     */
    public static function of(Round $round, Timestamp $after, Timestamp $until): array
    {
        if ($round->isEnded() || !$round->task()->reminders()->on) {
            return [];
        }

        $all = $round->state() === State::Waiting
            ? self::ofWaiting($round)
            : [...self::ofTheDate($round), ...self::ofTheSteps($round)];

        return Vec\sort_by(
            Vec\filter($all, static fn(self $one): bool => $one->at->after($after) && !$one->at->after($until)),
            static fn(self $one): int => $one->at->getSeconds(),
        );
    }

    /**
     * @return list<self>
     */
    private static function ofWaiting(Round $round): array
    {
        $again = $round->checkAgain();

        return (
            $again === null
                ? []
                : [new self($round, null, Kind::CheckAgain, $again->at(House::remindsAt()), self::whom($round))]
        );
    }

    /**
     * @return list<self>
     */
    private static function ofTheDate(Round $round): array
    {
        $day = $round->day();
        if ($day === null) {
            return [];
        }

        $settings = $round->task()->reminders();
        $time = $round->time() ?? House::remindsAt();
        $whom = self::whom($round);
        $startBy = $round->startBy();

        return Vec\filter_nulls([
            $settings->atDue ? new self($round, null, Kind::Due, $day->at($time), $whom) : null,
            $settings->daysBefore === null
                ? null
                : new self($round, null, Kind::Before, $day->plusDays(-$settings->daysBefore)->at($time), $whom),
            $settings->daysAfter === null
                ? null
                : new self($round, null, Kind::After, $day->plusDays($settings->daysAfter)->at($time), $whom),
            $settings->atStart && $startBy !== null
                ? new self($round, null, Kind::Start, $startBy->at(House::remindsAt()), $whom)
                : null,
        ]);
    }

    /**
     * A step that has a day of its own reminds on that day: its own person, or else the round's people.
     *
     * @return list<self>
     */
    private static function ofTheSteps(Round $round): array
    {
        $whom = self::whom($round);

        return Vec\filter_nulls(Vec\map($round->steps(), static function (Step $step) use ($round, $whom): ?self {
            $day = $step->day();
            $person = $step->person();

            return $step->isDone() || $day === null
                ? null
                : new self(
                    $round,
                    $step,
                    Kind::Step,
                    $day->at(House::remindsAt()),
                    $person === null ? $whom : [$person],
                );
        }));
    }

    /**
     * The people of the round, or its delegate. Of a round that each has to do, only those who have not yet.
     *
     * @return list<Person\Id>
     */
    private static function whom(Round $round): array
    {
        return $round->needsEveryone() ? $round->stillToTick() : $round->people();
    }

    // The time of day it speaks of: the round's own, when it has one.
    public function time(): ?ClockTime
    {
        return $this->step === null ? $this->round->time() : null;
    }
}
