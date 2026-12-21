<?php

declare(strict_types=1);

namespace Lares\Tasks\Model;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Overview\Group;
use Lares\Tasks\Model\Overview\Kind;
use Lares\Tasks\Model\Overview\Part;
use Lares\Tasks\Model\Overview\Row;
use Lares\Tasks\Model\Overview\Whose;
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
     * @param list<Round> $doneToday The rounds that were done today.
     */
    public static function of(array $open, array $doneToday, Whose $whose, Timestamp $now): self
    {
        $today = Day::containing($now);
        $rows = [];

        foreach ($open as $round) {
            $rows = [
                ...$rows,
                ...Vec\filter(Row::ofSteps($round, $today), static fn(Row $row): bool => $whose->sees($row->people())),
            ];

            if (!$whose->sees($round->people())) {
                continue;
            }

            $person = $whose->person();
            $tick = $person === null ? null : $round->tickOf($person);

            if ($tick === null) {
                $rows[] = new Row($round, null, Kind::ofRound($round, $today), $round->day(), $round->isOverdue($now));

                continue;
            }

            // Their part of a round that needs everyone is done, though the round is still open for the others.
            if (Day::containing($tick->at())->equals($today)) {
                $rows[] = new Row($round, null, Kind::Today, $round->day(), late: false, done: true);
            }
        }

        foreach ($doneToday as $round) {
            if (!$whose->sees($round->people())) {
                continue;
            }

            $rows[] = new Row($round, null, Kind::Today, $round->day(), late: false, done: true);
        }

        return new self(self::grouped($rows, $today));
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
                static fn(Row $one, Row $other): int => $one->place() <=> $other->place(),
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
