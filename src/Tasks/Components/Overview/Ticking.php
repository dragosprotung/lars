<?php

declare(strict_types=1);

namespace Lares\Tasks\Components\Overview;

use Lares\Core\Calendar\Dates;
use Lares\Core\Clock;
use Lares\Core\Command\CommandBus;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Household;
use Lares\Core\Model\Person;
use Lares\Tasks\Command\CompleteTask\CompleteTask;
use Lares\Tasks\Command\TickStep\TickStep;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task\Refused;
use Psl\Iter;
use Psl\Str;
use Psl\Vec;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * What a press on a row's box does: it works out who did it, sends the command, and says what became of the round.
 * Who did it and who ticked are two things to a task; which of them a box fills in by itself is decided here.
 */
final readonly class Ticking
{
    public function __construct(
        private CommandBus $commands,
        private Dates $dates,
        private Clock $clock,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param null|Person\Id $who Who did it, when the row has asked. Null leaves it to `doer()`.
     *
     * @return null|string What to say afterwards. Null when nothing was done yet: the row has to ask who did it.
     */
    public function round(Round $round, ?Person\Id $who, Person\Id $me, Household $household): ?string
    {
        $doer = $who ?? self::doer($round->people(), $me);

        if ($doer === null) {
            return null;
        }

        try {
            $this->commands->dispatch(new CompleteTask($round->task()->id(), $doer, $me));
        } catch (Refused) {
            return $this->translator->trans('tasks.said.refused');
        }

        if (!$round->isEnded()) {
            return $this->translator->trans('tasks.said.ticked', [
                'names' => Str\join(Vec\map(
                    $household->known($round->stillToTick()),
                    static fn(Person $one): string => $one->name(),
                ), glue: ', '),
            ]);
        }

        $next = $round->task()->round();
        $day = $next->day();

        if ($next === $round || $day === null) {
            return $this->translator->trans('tasks.said.done');
        }

        return $this->translator->trans('tasks.said.done_back', [
            'day' => $this->dates->short($day, Day::containing($this->clock->now())),
        ]);
    }

    // What to say when the round that was pressed is no longer open.
    public function gone(): string
    {
        return $this->translator->trans('tasks.said.refused');
    }

    // A step never asks: it is its own person's, or the round's as far as that says, or whoever ticks it.
    public function step(Round $round, string $id, Person\Id $me): string
    {
        $step = Iter\search($round->steps(), static fn(Step $step): bool => $step->id()->asString() === $id);

        if ($step === null) {
            return $this->translator->trans('tasks.said.refused');
        }

        $person = $step->person();

        try {
            $this->commands->dispatch(
                new TickStep(
                    $round->task()->id(),
                    $step->id(),
                    self::doer($person === null ? $round->people() : [$person], $me) ?? $me,
                    $me,
                ),
            );
        } catch (Refused) {
            return $this->translator->trans('tasks.said.refused');
        }

        return $this->translator->trans($round->stepsAllDone() ? 'tasks.said.steps_all_done' : 'tasks.said.step_done');
    }

    /**
     * Who did it, when a box is ticked without saying: whoever ticks, when it is theirs or anyone's;
     * its one person, when it is someone else's alone. Null when it is several other people's.
     *
     * @param list<Person\Id> $people Whose it is.
     */
    private static function doer(array $people, Person\Id $me): ?Person\Id
    {
        return match (true) {
            $people === [], Iter\any($people, static fn(Person\Id $one): bool => $one->equals($me)) => $me,
            Iter\count($people) === 1 => $people[0],
            default => null,
        };
    }
}
