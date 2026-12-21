<?php

declare(strict_types=1);

namespace Lares\Tasks\Components;

use Lares\Core\Command\CommandBus;
use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Model\Household;
use Lares\Core\Model\Person;
use Lares\Core\Projection\People;
use Lares\Tasks\Command\PutTaskBack\PutTaskBack;
use Lares\Tasks\Command\StartTask\StartTask;
use Lares\Tasks\Command\TakeBackTick\TakeBackTick;
use Lares\Tasks\Command\UntickStep\UntickStep;
use Lares\Tasks\Components\Overview\Ticking;
use Lares\Tasks\Components\TaskView\Facts;
use Lares\Tasks\Components\TaskView\History;
use Lares\Tasks\Components\TaskView\Line;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Refused;
use Lares\Tasks\Projection\Rounds;
use Lares\Tasks\Projection\Tags;
use Psl\Dict;
use Psl\Iter;
use Psl\Vec;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveListener;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\ComponentToolsTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * One task: what it is, its open round with its steps, the one large button, and its history.
 * It always shows the task's latest round, so after a repeating task is done it shows the round that followed.
 */
#[AsLiveComponent]
final class TaskView
{
    use DefaultActionTrait;
    use ComponentToolsTrait;

    private const string OVERVIEW = 'Tasks:Components:Overview';

    // The task's id. The address it came from was checked by the controller.
    #[LiveProp]
    public string $task = '';

    // `task` or `history`.
    #[LiveProp(writable: true)]
    public string $tab = 'task';

    // Done was pressed while steps are still open, and waits to hear whether that is meant.
    #[LiveProp]
    public bool $unsure = false;

    // Done was pressed on a round of several other people, and waits to hear who did it.
    #[LiveProp]
    public bool $asking = false;

    private ?Household $household = null;

    public function __construct(
        private readonly Rounds $rounds,
        private readonly People $people,
        private readonly Tags $tags,
        private readonly CommandBus $commands,
        private readonly Security $security,
        private readonly Ticking $ticking,
        private readonly Facts $facts,
        private readonly History $history,
    ) {}

    // The task's latest round: the open one, or the last one of a task that has ended.
    public function round(): Round
    {
        return $this->rounds->latestOf(Task\Id::fromString($this->task)) ?? throw new NotFoundHttpException();
    }

    public function facts(): Facts
    {
        return $this->facts;
    }

    public function household(): Household
    {
        $this->household ??= Household::of($this->people->all());

        return $this->household;
    }

    /**
     * @return list<Tag> The task's tags that still exist, in the task's order.
     */
    public function tagsOf(Round $round): array
    {
        $tags = Dict\reindex($this->tags->all(), static fn(Tag $tag): string => $tag->id()->asString());

        return Vec\filter_nulls(Vec\map(
            $round->task()->definition()->tags,
            static fn(Tag\Id $tag): ?Tag => $tags[$tag->asString()] ?? null,
        ));
    }

    /**
     * @return list<Line>
     */
    public function lines(): array
    {
        return $this->history->of($this->round()->task(), $this->household());
    }

    // Whether the one who looks has done their part of a round that each of its people has to do.
    public function hasDoneTheirPart(Round $round): bool
    {
        return !$round->isEnded() && $round->tickOf($this->me()) !== null;
    }

    /**
     * @return list<Person> Those to choose from when Done asks who did it.
     */
    public function askable(Round $round): array
    {
        $people = $this->household()->known($round->people());
        $me = $this->household()->person($this->me()->asString());

        return $me === null || $round->needsEveryone() ? $people : [...$people, $me];
    }

    public function openSteps(Round $round): int
    {
        return Iter\count(Vec\filter($round->steps(), static fn(Step $step): bool => !$step->isDone()));
    }

    /**
     * The large button. With steps still open it asks first, and so it does when the round is several other people's.
     *
     * @param string $who The id of who did it, once it has asked.
     */
    #[LiveAction]
    public function done(#[LiveArg] string $who = ''): void
    {
        $round = $this->round();

        if ($round->isEnded()) {
            $this->leave();
            $this->say($this->ticking->gone());

            return;
        }

        // The second press, on the question's own button, is the answer.
        if (!$this->unsure && !$this->asking && $this->openSteps($round) > 0) {
            $this->unsure = true;

            return;
        }

        $said = $this->ticking->round($round, $this->household()->person($who)?->id(), $this->me(), $this->household());

        $this->unsure = false;
        $this->asking = $said === null;

        if ($said !== null) {
            $this->say($said);
        }
    }

    // The question is left alone after all.
    #[LiveAction]
    public function leave(): void
    {
        $this->unsure = false;
        $this->asking = false;
    }

    // One's own part of a round that each has to do is taken back.
    #[LiveAction]
    public function takeBack(): void
    {
        $this->attempt(new TakeBackTick(Task\Id::fromString($this->task), $this->me(), $this->me()));
    }

    // Start, and pressed again: not started after all.
    #[LiveAction]
    public function start(): void
    {
        $task = Task\Id::fromString($this->task);

        $this->attempt(
            $this->round()->state() === State::InProgress
                ? new PutTaskBack($task, $this->me())
                : new StartTask($task, $this->me()),
        );
    }

    // A step's box: ticked, and pressed again, open.
    #[LiveAction]
    public function step(#[LiveArg] string $step): void
    {
        $round = $this->round();
        $pressed = Iter\search($round->steps(), static fn(Step $one): bool => $one->id()->asString() === $step);

        if ($pressed === null || $round->isEnded()) {
            $this->say($this->ticking->gone());

            return;
        }

        if ($pressed->isDone()) {
            $this->attempt(new UntickStep($round->task()->id(), $pressed->id(), $this->me()));

            return;
        }

        $this->ticking->step($round, $step, $this->me());
        $this->emit('tasks:changed', componentName: self::OVERVIEW);
    }

    // Something about a task changed elsewhere on the page: the view is drawn again.
    #[LiveListener('tasks:changed')]
    public function changed(): void {}

    private function attempt(PutTaskBack|StartTask|TakeBackTick|UntickStep $command): void
    {
        try {
            $this->commands->dispatch($command);
        } catch (Refused) {
            $this->say($this->ticking->gone());

            return;
        }

        $this->emit('tasks:changed', componentName: self::OVERVIEW);
    }

    private function say(string $text): void
    {
        $this->dispatchBrowserEvent('message:show', ['text' => $text]);
        $this->emit('tasks:changed', componentName: self::OVERVIEW);
    }

    private function me(): Person\Id
    {
        $user = $this->security->getUser();

        return $user instanceof SignedIn ? $user->person() : throw new AccessDeniedException();
    }
}
