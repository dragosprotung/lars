<?php

declare(strict_types=1);

namespace Lares\Tasks\Mcp;

use Lares\Tasks\Components\TaskView\History;
use Lares\Tasks\Components\TaskView\Line;
use Lares\Tasks\Components\TaskView\Repeats;
use Lares\Tasks\Model\Overview\Row;
use Lares\Tasks\Model\Repeat;
use Lares\Tasks\Model\Repeat\DayOfMonth;
use Lares\Tasks\Model\Repeat\Every;
use Lares\Tasks\Model\Repeat\NthWeekday;
use Lares\Tasks\Model\Repeat\Weekdays;
use Lares\Tasks\Model\Repeat\Yearly;
use Lares\Tasks\Model\Round\Tick;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Priority;
use Psl\DateTime\Timestamp;
use Psl\DateTime\Weekday;
use Psl\Dict;
use Psl\Iter;
use Psl\Str;
use Psl\Vec;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * A task as it is stored, written out for a program: names for people and tags, the house's days and times.
 * Every tool that changes a task answers with this, so what is reported is what is there and not what was sent.
 */
final readonly class Written
{
    // Whatever language the person reads Lares in, a program is answered in one.
    private const string LANGUAGE = 'en';

    public function __construct(
        private Repeats $repeats,
        private History $history,
        private LocaleSwitcher $locale,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function task(Task $task, Book $book, Timestamp $now): array
    {
        $definition = $task->definition();
        $round = $task->round();

        return [
            'id' => $task->id()->asString(),
            'title' => $definition->title,
            'notes' => $definition->notes,
            'priority' => $definition->priority->value,
            'people' => $book->people($definition->people),
            'shared' => $definition->sharing->value,
            'tags' => $book->tags($definition->tags),
            'repeat' => $this->repeat($definition->repeat),
            'takesDays' => $definition->takesDays,
            'reminders' => [
                'on' => $task->reminders()->on,
                'atDue' => $task->reminders()->atDue,
                'daysBefore' => $task->reminders()->daysBefore,
                'daysAfter' => $task->reminders()->daysAfter,
                'atStart' => $task->reminders()->atStart,
            ],
            'state' => $round->state()->value,
            'day' => $round->day()?->asString(),
            'time' => $round->time()?->asString(),
            'overdue' => $round->isOverdue($now),
            'startBy' => $round->startBy()?->asString(),
            'waitingFor' => $round->reason(),
            'checkAgain' => $round->checkAgain()?->asString(),
            'delegatedTo' => $book->person($round->delegate()),
            'doneBy' => $book->people(Vec\map($round->ticks(), static fn(Tick $tick): mixed => $tick->person())),
            'stillToDoIt' => $round->needsEveryone() ? $book->people($round->stillToTick()) : [],
            'steps' => Vec\map($round->steps(), static fn(Step $step): array => [
                'id' => $step->id()->asString(),
                'title' => $step->title(),
                'person' => $book->person($step->person()),
                'day' => $step->day()?->asString(),
                'done' => $step->isDone(),
            ]),
            'history' => $this->locale->runWithLocale(self::LANGUAGE, fn(): array => Vec\map(
                $this->history->of($task, $book->household),
                static fn(Line $line): string => Str\join([$line->when, $line->text, ...$line->more], glue: ' '),
            )),
        ];
    }

    /**
     * A line of the list, with nothing in it that is empty: a list is long, and what is not there is not so.
     *
     * @return array<string, mixed>
     */
    public function row(Row $row, Book $book): array
    {
        $task = $row->task();
        $definition = $task->definition();
        $steps = $row->round->steps();

        return Dict\filter(
            [
                'id' => $task->id()->asString(),
                'title' => $definition->title,
                'step' => $row->step === null
                    ? null
                    : ['id' => $row->step->id()->asString(), 'title' => $row->step->title()],
                'group' => $row->kind->value,
                'day' => $row->day?->asString(),
                'time' => $row->step === null ? $row->round->time()?->asString() : null,
                'overdue' => $row->late,
                'done' => $row->done,
                'state' => $row->round->state()->value,
                'startBy' => $row->step === null ? $row->round->startBy()?->asString() : null,
                'checkAgain' => $row->step === null ? $row->round->checkAgain()?->asString() : null,
                'people' => $book->people($row->people()),
                'tags' => $book->tags($definition->tags),
                'priority' => $definition->priority === Priority::None ? null : $definition->priority->value,
                'repeats' => $this->repeat($definition->repeat)['inWords'] ?? null,
                'steps' =>
                    $row->step !== null || $steps === []
                        ? null
                        : Str\format(
                            '%d of %d done',
                            Iter\count(Vec\filter($steps, static fn(Step $step): bool => $step->isDone())),
                            Iter\count($steps),
                        ),
            ],
            static fn(mixed $value): bool => $value !== null && $value !== false && $value !== [],
        );
    }

    /**
     * @return null|array<string, mixed> The rule as a program gives it, and in words.
     */
    public function repeat(?Repeat $repeat): ?array
    {
        if ($repeat === null) {
            return null;
        }

        $rule = match (true) {
            $repeat instanceof Every => [
                'kind' => 'every',
                'count' => $repeat->count,
                'unit' => $repeat->unit->value,
                'fromCompletion' => $repeat->fromCompletion,
            ],
            $repeat instanceof Weekdays => [
                'kind' => 'weekdays',
                'weekdays' => Vec\map($repeat->weekdays, self::weekday(...)),
            ],
            $repeat instanceof NthWeekday => [
                'kind' => Drafting::NTH_WEEKDAY,
                'nth' => $repeat->nth->value,
                'weekday' => self::weekday($repeat->weekday),
            ],
            $repeat instanceof DayOfMonth => ['kind' => Drafting::DAY_OF_MONTH, 'day' => $repeat->day],
            $repeat instanceof Yearly => ['kind' => 'yearly', 'month' => $repeat->month, 'day' => $repeat->day],
            default => [],
        };

        return [
            ...$rule,
            'inWords' => $this->locale->runWithLocale(self::LANGUAGE, fn(): string => $this->repeats->inWords($repeat)),
        ];
    }

    public static function weekday(Weekday $weekday): string
    {
        return Str\lowercase($weekday->name);
    }
}
