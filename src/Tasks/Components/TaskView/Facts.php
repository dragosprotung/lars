<?php

declare(strict_types=1);

namespace Lares\Tasks\Components\TaskView;

use Lares\Core\Calendar\Dates;
use Lares\Core\Clock;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Household;
use Lares\Core\Model\Person;
use Lares\Tasks\Components\Overview\Mark;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Round\Tick;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task\Sharing;
use Psl\Iter;
use Psl\Str;
use Psl\Vec;
use Symfony\Contracts\Translation\TranslatorInterface;

// Writes what the task view says about a round, in the reader's language.
final readonly class Facts
{
    public function __construct(
        private TranslatorInterface $translator,
        private Dates $dates,
        private Clock $clock,
        private Repeats $repeats,
    ) {}

    // The line above the title. Null for a round that is simply open and not late.
    public function state(Round $round): ?Mark
    {
        $started = $round->startedAt();
        $ended = $round->endedAt();

        return match (true) {
            $round->state() === State::InProgress && $started !== null => $this->mark(
                'progress',
                'lucide:play',
                'in_progress',
                [
                    'since' => $this->dates->moment($started),
                ],
            ),
            $round->state() === State::Waiting => $this->mark('waiting', 'lucide:hourglass', 'waiting'),
            $ended !== null => $this->mark(
                $round->state() === State::Done ? 'done' : 'ended',
                $round->state() === State::Done ? 'lucide:check' : 'lucide:ban',
                $round->state()->value,
                ['when' => $this->dates->moment($ended)],
            ),
            $round->isOverdue($this->clock->now()) => $this->mark('late', 'lucide:calendar', 'overdue'),
            default => null,
        };
    }

    /**
     * @return list<string> What a waiting round waits for, and when to look at it again.
     */
    public function waiting(Round $round): array
    {
        $checkAgain = $round->checkAgain();

        return Vec\filter_nulls([
            $round->reason(),
            $checkAgain === null
                ? null
                : $this->translator->trans('tasks.mark.check_again_on', ['day' => $this->dates->long($checkAgain)]),
        ]);
    }

    public function due(Round $round): string
    {
        $day = $round->day();

        if ($day === null) {
            return $this->translator->trans('tasks.task.no_date');
        }

        return Str\trim($this->dates->long($day) . ' ' . ($round->time()?->asString() ?? ''));
    }

    // Null for a task that does not repeat.
    public function repeat(Round $round): ?string
    {
        $repeat = $round->task()->definition()->repeat;

        return $repeat === null ? null : $this->repeats->inWords($repeat);
    }

    // How several people share a round, or that it was handed to one of them. Null when there is nothing to say.
    public function sharing(Round $round, Household $household): ?string
    {
        $delegate = $round->delegate();

        if ($delegate !== null) {
            return $this->translator->trans('tasks.task.handed', [
                'name' => $household->person($delegate->asString())?->name() ?? '',
            ]);
        }

        if (Iter\count($round->people()) < 2) {
            return null;
        }

        if ($round->task()->sharing() === Sharing::Any) {
            return $this->translator->trans('tasks.task.shared_any');
        }

        $ticked = $household->known(Vec\map($round->ticks(), static fn(Tick $tick): Person\Id => $tick->person()));

        return Str\join([
            $this->translator->trans('tasks.task.shared_all'),
            ...Vec\map($ticked, fn(Person $person): string => $this->translator->trans('tasks.task.has_ticked', [
                'name' => $person->name(),
            ])),
        ], glue: ' · ');
    }

    // Null for a task that does not take long.
    public function takes(Round $round): ?string
    {
        $days = $round->task()->takesDays();
        $startBy = $round->startBy();

        if ($days === null) {
            return null;
        }

        return (
            $startBy === null
                ? $this->translator->trans('tasks.task.takes', ['days' => $days])
                : $this->translator->trans('tasks.task.takes_start', [
                    'days' => $days,
                    'day' => $this->dates->near($startBy, Day::containing($this->clock->now())),
                ])
        );
    }

    // The day of a step that has one of its own.
    public function stepDay(Step $step): ?string
    {
        $day = $step->day();

        return $day === null ? null : $this->dates->near($day, Day::containing($this->clock->now()));
    }

    // Who ticked a step that is done, and when; and who did it, when that was someone else.
    public function stepDone(Step $step, Household $household): ?string
    {
        $at = $step->doneAt();
        $by = $step->tickedBy();
        $who = $step->doneBy();

        if ($at === null || $by === null || $who === null) {
            return null;
        }

        return $this->translator->trans('tasks.task.step_done', [
            'for' => $who->equals($by) ? 'self' : 'another',
            'who' => $household->person($by->asString())?->name() ?? '',
            'person' => $household->person($who->asString())?->name() ?? '',
            'when' => $this->dates->moment($at),
        ]);
    }

    /**
     * @param array<string, int|string> $with
     */
    private function mark(string $kind, string $icon, string $state, array $with = []): Mark
    {
        return new Mark($kind, $icon, $this->translator->trans('tasks.task.state.' . $state, $with));
    }
}
