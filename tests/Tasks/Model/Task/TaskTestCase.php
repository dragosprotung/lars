<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Task;

use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Repeat;
use Lares\Tasks\Model\Repeat\Every;
use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Repeat\Weekdays;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Action;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Model\Task\Entry;
use Lares\Tasks\Model\Task\Sharing;
use Override;
use PHPUnit\Framework\TestCase;
use Psl\DateTime\Timestamp;
use Psl\DateTime\Weekday;
use Psl\Str;
use Psl\Vec;

// December 2026 has its Saturdays on the 5th, 12th, 19th and 26th; the tests are written on that calendar.
abstract class TaskTestCase extends TestCase
{
    protected Person\Id $dragos;
    protected Person\Id $oana;
    protected Person\Id $claude;

    #[Override]
    protected function setUp(): void
    {
        $this->dragos = Person\Id::generate();
        $this->oana = Person\Id::generate();
        $this->claude = Person\Id::generate();
    }

    /**
     * A task of Dragos's, added on the first of December.
     *
     * @param null|string $day Its date, with its time when it has one: `2026-12-19` or `2026-12-19 18:00`.
     * @param null|list<Person\Id> $people Null: Dragos alone.
     * @param null|int<1, max> $takesDays
     */
    protected function task(
        ?string $day = '2026-12-19',
        ?Repeat $repeat = null,
        ?array $people = null,
        Sharing $sharing = Sharing::Any,
        ?int $takesDays = null,
    ): Task {
        $parts = $day === null ? [] : Str\split($day, delimiter: ' ');
        $date = $parts[0] ?? null;
        $time = $parts[1] ?? null;

        return new Task(
            Task\Id::generate(),
            new Definition(
                'Descale the coffee maker',
                people: $people ?? [$this->dragos],
                sharing: $sharing,
                repeat: $repeat,
                takesDays: $takesDays,
            ),
            $date === null ? null : self::day($date),
            $time === null ? null : ClockTime::fromString($time),
            $this->dragos,
            self::at('2026-12-01'),
        );
    }

    protected static function everySaturday(): Repeat
    {
        return new Weekdays(Weekday::Saturday);
    }

    /**
     * @param int<1, max> $count
     */
    protected static function every(int $count, Unit $unit, bool $fromCompletion = false): Repeat
    {
        // The day it counts from is the task's to set.
        return new Every($count, $unit, Day::of(2000, 1, 1), $fromCompletion);
    }

    protected static function day(string $day): Day
    {
        return Day::fromString($day);
    }

    // A moment on the house's clocks.
    protected static function at(string $day, string $time = '12:00'): Timestamp
    {
        return self::day($day)->at(ClockTime::fromString($time));
    }

    /**
     * @return list<null|string>
     */
    protected static function days(Task $task): array
    {
        return Vec\map($task->rounds(), static fn(Round $round): ?string => $round->day()?->asString());
    }

    /**
     * @return list<Action>
     */
    protected static function actions(Task $task): array
    {
        return Vec\map($task->log(), static fn(Entry $entry): Action => $entry->action);
    }

    /**
     * @param list<Person\Id> $people
     *
     * @return list<string>
     */
    protected static function ids(array $people): array
    {
        return Vec\map($people, static fn(Person\Id $person): string => $person->asString());
    }

    /**
     * @return list<string>
     */
    protected static function titles(Round $round): array
    {
        return Vec\map($round->steps(), static fn(Step $step): string => $step->title());
    }
}
