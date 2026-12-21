<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Overview;

use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Filter\Conditions;
use Lares\Tasks\Model\Overview;
use Lares\Tasks\Model\Overview\Kind;
use Lares\Tasks\Model\Overview\Row;
use Lares\Tasks\Model\Overview\Whose;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tests\Tasks\Model\Task\TaskTestCase;
use Psl\Str;
use Psl\Vec;

// The tests look at the overview on Monday the 21st of December 2026, at noon, unless they say otherwise.
abstract class OverviewTestCase extends TaskTestCase
{
    protected const string TODAY = '2026-12-21';

    /**
     * @param non-empty-string $title
     * @param null|string $day Its date, with its time when it has one: `2026-12-21` or `2026-12-21 18:00`.
     * @param null|list<Person\Id> $people Null: Dragos alone.
     */
    protected function titled(string $title, ?string $day = self::TODAY, ?array $people = null): Task
    {
        return $this->defined(new Definition($title, people: $people ?? [$this->dragos]), $day);
    }

    /**
     * @param null|string $day As for `titled()`.
     */
    protected function defined(Definition $definition, ?string $day = self::TODAY): Task
    {
        $parts = $day === null ? [] : Str\split($day, delimiter: ' ');
        $date = $parts[0] ?? null;
        $time = $parts[1] ?? null;

        return new Task(
            Task\Id::generate(),
            $definition,
            $date === null ? null : self::day($date),
            $time === null ? null : ClockTime::fromString($time),
            $this->dragos,
            self::at('2026-12-01'),
        );
    }

    /**
     * What Dragos sees of those tasks, unless someone else is looking.
     *
     * @param list<Task> $tasks Those whose latest round has ended count as done today.
     */
    protected function overview(
        array $tasks,
        ?Whose $whose = null,
        string $today = self::TODAY,
        string $time = '12:00',
        ?Conditions $conditions = null,
    ): Overview {
        $rounds = Vec\map($tasks, static fn(Task $task): Round => $task->round());

        return Overview::of(
            Vec\filter($rounds, static fn(Round $round): bool => !$round->isEnded()),
            Vec\filter($rounds, static fn(Round $round): bool => $round->isEnded()),
            $whose ?? Whose::mine($this->dragos),
            $conditions ?? new Conditions(),
            self::at($today, $time),
        );
    }

    /**
     * @return list<string> The names of the overview's groups, in their order.
     */
    protected static function kinds(Overview $overview): array
    {
        return Vec\map($overview->groups, static fn(Overview\Group $group): string => $group->kind->value);
    }

    /**
     * @return list<string> The titles of a group's rows, in their order. Empty when the group is not there.
     */
    protected static function rows(Overview $overview, Kind $kind): array
    {
        return Vec\map($overview->group($kind)->rows ?? [], static fn(Row $row): string => $row->title());
    }

    protected static function row(Overview $overview, Kind $kind): Row
    {
        return $overview->group($kind)->rows[0] ?? self::fail('Nothing is listed under ' . $kind->value);
    }
}
