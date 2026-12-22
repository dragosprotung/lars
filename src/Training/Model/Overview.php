<?php

declare(strict_types=1);

namespace Lares\Training\Model;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Garmin\Activity;
use Lares\Training\Model\Overview\Entry;
use Lares\Training\Model\Overview\Matching;
use Lares\Training\Model\Overview\Totals;
use Lares\Training\Model\Overview\Week;
use Lares\Training\Model\Race\Priority;
use Lares\Training\Model\Season\Phase;
use Psl\Iter;
use Psl\Vec;

/**
 * A season as it stands on a day: its sessions with what was done of them, its weeks, and what they come to.
 * It is worked out anew from the plan and Garmin's activities each time, and never kept.
 */
final readonly class Overview
{
    /**
     * @param list<Entry> $entries In the order of their days.
     * @param list<Race> $races In the order of their days.
     * @param list<Week> $weeks From the week the season starts in to the one it ends in.
     * @param null|Day $start Null when nothing is in the season yet.
     */
    private function __construct(
        public Season $season,
        public array $entries,
        public array $races,
        public array $weeks,
        public ?Day $start,
        public ?Day $end,
        public Day $today,
    ) {}

    /**
     * @param list<Race> $races The season's.
     * @param list<Session> $sessions The season's.
     * @param list<Activity> $activities The athlete's: those outside the season's own days are left out.
     */
    public static function of(Season $season, array $races, array $sessions, array $activities, Day $today): self
    {
        $races = Vec\sort(
            $races,
            static fn(Race $one, Race $other): int => (
                $one->event()->day->asString() <=> $other->event()->day->asString()
            ),
        );
        $sessions = Vec\sort(
            $sessions,
            static fn(Session $one, Session $other): int => (
                [$one->day()->asString(), $one->position()] <=> [$other->day()->asString(), $other->position()]
            ),
        );
        $entries = Matching::of(
            $sessions,
            Vec\filter($activities, static fn(Activity $activity): bool => $season->covers($activity->day())),
            $today,
        );
        $start = $season->start() ?? self::first($entries, $races);
        $end = $season->end() ?? Iter\last($races)?->event()->day ?? Iter\last($entries)?->day;

        return new self(
            $season,
            $entries,
            $races,
            Week::ofSeason($season, $entries, $start, $end),
            $start,
            $end,
            $today,
        );
    }

    public function phaseOn(Day $day): ?Phase
    {
        return Iter\search($this->season->phases(), static fn(Phase $phase): bool => $phase->span->contains($day));
    }

    // The week that day lies in. Null outside the season.
    public function weekOf(Day $day): ?Week
    {
        $monday = $day->monday();

        return Iter\search($this->weeks, static fn(Week $week): bool => $week->start->equals($monday));
    }

    // Of a race today it is that one.
    public function nextRace(?Priority $priority = null): ?Race
    {
        return Iter\search(
            $this->races,
            fn(Race $race): bool => (
                !$race->event()->day->isBefore($this->today)
                && ($priority === null || $race->aim()->priority === $priority)
            ),
        );
    }

    // Everything up to today, today's sessions included.
    public function toDate(): Totals
    {
        return Totals::of(Vec\filter($this->entries, fn(Entry $entry): bool => !$entry->day->isAfter($this->today)));
    }

    /**
     * @return list<Entry> The planned sessions whose turn has come: those of earlier days, and those of today once they are done.
     */
    public function due(): array
    {
        return Vec\filter(
            $this->entries,
            fn(Entry $entry): bool => (
                $entry->planned !== null
                && ($entry->day->isBefore($this->today) || $entry->day->equals($this->today) && $entry->done !== null)
            ),
        );
    }

    /**
     * @param list<Entry> $entries
     * @param list<Race> $races
     */
    private static function first(array $entries, array $races): ?Day
    {
        $entry = Iter\first($entries)?->day;
        $race = Iter\first($races)?->event()->day;

        return $entry === null || $race !== null && $race->isBefore($entry) ? $race : $entry;
    }
}
