<?php

declare(strict_types=1);

namespace Lares\Tasks\Model;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Filter\Conditions;
use Lares\Tasks\Model\Overview\Group;
use Lares\Tasks\Model\Overview\Kind;
use Lares\Tasks\Model\Overview\Part;
use Lares\Tasks\Model\Overview\Row;
use Lares\Tasks\Model\Overview\Whose;
use Lares\Tasks\Model\Round\State;
use Psl\DateTime\Timestamp;
use Psl\Vec;

/**
 * What is to do, grouped by when: the screen Tasks opens on.
 * A round is listed once: by its state when it is in progress or waiting, and by its day otherwise.
 * A step with a day of its own is listed too, on that day, whatever group its round is in.
 */
final readonly class Overview
{
    // What lies further off is listed by month this many months ahead, and by year beyond.
    private const int MONTHS_AHEAD = 12;

    /**
     * @param list<Group> $groups Those that hold something, in the order of their kinds.
     */
    private function __construct(
        public array $groups,
    ) {}

    /**
     * @param list<Round> $open Every round that has not ended.
     * @param list<Round> $ended Rounds that have ended and are to be listed: those done today,
     *                           or everything that has ended when the conditions ask for that.
     */
    public static function of(array $open, array $ended, Whose $whose, Conditions $conditions, Timestamp $now): self
    {
        $today = Day::containing($now);
        $rows = [];

        foreach ($open as $round) {
            $rows = [...$rows, ...Row::ofSteps($round, $today), ...Row::ofOpen($round, $whose->person(), $now)];
        }

        // What has ended is a group of its own when it is asked for; otherwise it is what was done today.
        $kind = $conditions->wantsEnded() ? Kind::Ended : Kind::Today;

        foreach ($ended as $round) {
            $rows[] = new Row($round, null, $kind, $round->day(), late: false, done: true);
        }

        return new self(self::grouped(Vec\filter($rows, static fn(Row $row): bool => self::keeps(
            $row,
            $whose,
            $conditions,
            $today,
        )), $today));
    }

    // The same without what is done.
    public function withoutDone(): self
    {
        return new self(Vec\filter_nulls(Vec\map(
            $this->groups,
            static fn(Group $group): ?Group => $group->withoutDone(),
        )));
    }

    public function group(Kind $kind): ?Group
    {
        foreach ($this->groups as $group) {
            if ($group->kind === $kind) {
                return $group;
            }
        }

        return null;
    }

    // Whether a row is for whoever looks and fits what the list is narrowed down to.
    private static function keeps(Row $row, Whose $whose, Conditions $conditions, Day $today): bool
    {
        $state = $row->round->state();

        return (
            $whose->sees($row->people())
            // What was done today is listed as such, whatever states are asked for.
            && ($row->kind === Kind::Today && $state === State::Done || $conditions->lists($state))
            && $conditions->fits($row->round, $row->step, $row->day, $today)
        );
    }

    /**
     * @param list<Row> $rows
     *
     * @return list<Group>
     */
    private static function grouped(array $rows, Day $today): array
    {
        $groups = [];

        foreach (Kind::cases() as $kind) {
            $ofTheKind = Vec\sort(
                Vec\filter($rows, static fn(Row $row): bool => $row->kind === $kind),
                // What has ended is listed by when it did, the latest first.
                static fn(Row $one, Row $other): int => $kind === Kind::Ended
                    ? ($other->round->endedAt()?->getSeconds() ?? 0) <=> ($one->round->endedAt()?->getSeconds() ?? 0)
                    : $one->place() <=> $other->place(),
            );

            if ($ofTheKind === []) {
                continue;
            }

            $groups[] = new Group(
                $kind,
                $ofTheKind,
                $kind === Kind::Later ? Part::split($ofTheKind, $today, self::MONTHS_AHEAD) : [],
            );
        }

        return $groups;
    }
}
