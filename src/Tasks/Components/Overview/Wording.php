<?php

declare(strict_types=1);

namespace Lares\Tasks\Components\Overview;

use Lares\Core\Calendar\Dates;
use Lares\Core\Clock;
use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Overview\Kind;
use Lares\Tasks\Model\Overview\Part;
use Lares\Tasks\Model\Overview\Row;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Model\Task\Priority;
use Lares\Tasks\Projection\Tags;
use Psl\Dict;
use Psl\Iter;
use Psl\Str;
use Psl\Vec;
use Symfony\Contracts\Translation\TranslatorInterface;

// Writes what the overview says about a row in small, in the reader's language: its marks, its tags, a month's name.
final readonly class Wording
{
    public function __construct(
        private Dates $dates,
        private TranslatorInterface $translator,
        private Clock $clock,
        private Tags $tags,
    ) {}

    /**
     * @return list<Mark> The small facts under a row's title.
     */
    public function marks(Row $row): array
    {
        $today = Day::containing($this->clock->now());

        if ($row->kind === Kind::Ended) {
            return Vec\filter_nulls([$this->ended($row->round)]);
        }

        if ($row->done) {
            return Vec\filter_nulls([$this->back($row->round, $today)]);
        }

        if ($row->step !== null) {
            return Vec\filter_nulls([$this->due($row, $today)]);
        }

        return Vec\filter_nulls([
            $this->inProgress($row, $today),
            $row->isToStart($today) ? $this->mark('start', 'lucide:timer', 'tasks.mark.start') : null,
            $this->due($row, $today),
            $this->waiting($row, $today),
            $row->task()->repeats() ? $this->mark('repeat', 'lucide:repeat', 'tasks.mark.repeats') : null,
            $this->steps($row->round),
            $this->priority($row),
            $this->ticked($row->round),
        ]);
    }

    /**
     * @return list<Tag> The tags of a row's task that still exist. A step and a row that is done show none.
     */
    public function tags(Row $row): array
    {
        $ids = $row->task()->definition()->tags;

        if ($row->step !== null || $row->done || $ids === []) {
            return [];
        }

        $tags = Dict\reindex($this->tags->all(), static fn(Tag $tag): string => $tag->id()->asString());

        return Vec\filter_nulls(Vec\map($ids, static fn(Tag\Id $tag): ?Tag => $tags[$tag->asString()] ?? null));
    }

    // What the link to a task is called in a message.
    public function open(): string
    {
        return $this->translator->trans('tasks.said.open');
    }

    // "January 2027" for a month, "2028" for a year.
    public function part(Part $part): string
    {
        return $part->month === null ? (string) $part->year : $this->dates->month($part->year, $part->month);
    }

    // How a task ended, and when.
    private function ended(Round $round): ?Mark
    {
        $at = $round->endedAt();

        return $at === null ? null : $this->mark('ended', '', 'tasks.task.state.' . $round->state()->value, [
                'when' => $this->dates->moment($at),
            ]);
    }

    // When a round that was done comes back, for a task that repeats.
    private function back(Round $done, Day $today): ?Mark
    {
        $next = $done->task()->round();
        $day = $next->day();

        if ($next === $done || $day === null) {
            return null;
        }

        return $this->mark('back', '', 'tasks.mark.back', ['day' => $this->dates->short($day, $today)]);
    }

    private function inProgress(Row $row, Day $today): ?Mark
    {
        $started = $row->round->startedAt();

        if ($row->kind !== Kind::InProgress || $started === null) {
            return null;
        }

        return $this->mark('progress', 'lucide:play', 'tasks.mark.in_progress', [
            'day' => $this->dates->near(Day::containing($started), $today),
        ]);
    }

    private function due(Row $row, Day $today): ?Mark
    {
        $day = $row->day;

        if ($day === null) {
            return null;
        }

        $time = $row->step === null ? $row->round->time()?->asString() : null;

        // Under "Today" and "Tomorrow" the day is already said, unless the row is under "Today" for another reason.
        $said = match ($row->kind) {
            Kind::Today => $day->equals($today),
            Kind::Tomorrow => true,
            default => false,
        };

        if ($said && $time === null) {
            return null;
        }

        return new Mark(
            $row->late ? 'late' : 'due',
            $said ? 'lucide:clock' : 'lucide:calendar',
            Str\trim(($said ? '' : $this->dates->near($day, $today)) . ' ' . ($time ?? '')),
        );
    }

    // What a waiting round waits for, and the day to look at it again: said loudly once that day has come.
    private function waiting(Row $row, Day $today): ?Mark
    {
        $round = $row->round;

        if ($round->state() !== State::Waiting) {
            return null;
        }

        $checkAgain = $round->checkAgain();
        $again = match (true) {
            $row->isToCheckAgain() => $this->translator->trans('tasks.mark.check_again'),
            $checkAgain !== null => $this->translator->trans('tasks.mark.check_again_on', [
                'day' => $this->dates->near($checkAgain, $today),
            ]),
            default => null,
        };
        $parts = Vec\filter_nulls([$again, $round->reason()]);

        return new Mark(
            $row->isToCheckAgain() ? 'start' : 'waiting',
            'lucide:hourglass',
            $parts === [] ? $this->translator->trans('tasks.mark.waiting') : Str\join($parts, glue: ' · '),
        );
    }

    private function steps(Round $round): ?Mark
    {
        $steps = $round->steps();

        if ($steps === []) {
            return null;
        }

        return $this->mark('steps', 'lucide:list-todo', 'tasks.mark.steps', [
            'done' => Iter\count(Vec\filter($steps, static fn(Step $step): bool => $step->isDone())),
            'all' => Iter\count($steps),
        ]);
    }

    private function priority(Row $row): ?Mark
    {
        $priority = $row->task()->definition()->priority;

        // Only a high one is loud.
        return $priority === Priority::None
            ? null
            : $this->mark(
                $priority === Priority::High ? 'urgent' : 'priority',
                'lucide:flag',
                'tasks.priority.' . $priority->value,
            );
    }

    // How many of its people have done a round that each of them has to do.
    private function ticked(Round $round): ?Mark
    {
        if (!$round->needsEveryone()) {
            return null;
        }

        return $this->mark('share', 'lucide:users', 'tasks.mark.ticked', [
            'done' => Iter\count($round->ticks()),
            'all' => Iter\count($round->people()),
        ]);
    }

    /**
     * @param array<string, int|string> $with
     */
    private function mark(string $kind, string $icon, string $key, array $with = []): Mark
    {
        return new Mark($kind, $icon, $this->translator->trans($key, $with));
    }
}
