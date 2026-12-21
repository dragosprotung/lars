<?php

declare(strict_types=1);

namespace Lares\Tasks\Components;

use Lares\Core\Calendar\Dates;
use Lares\Core\Clock;
use Lares\Core\Command\Command;
use Lares\Core\Command\CommandBus;
use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Household;
use Lares\Core\Model\Person;
use Lares\Core\Projection\People;
use Lares\Tasks\Command\CloneTask\CloneTask;
use Lares\Tasks\Command\CloseTask\CloseTask;
use Lares\Tasks\Command\DelegateTask\DelegateTask;
use Lares\Tasks\Command\DeleteTask\DeleteTask;
use Lares\Tasks\Command\PutTaskBack\PutTaskBack;
use Lares\Tasks\Command\ReopenTask\ReopenTask;
use Lares\Tasks\Command\SkipTask\SkipTask;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Refused;
use Lares\Tasks\Projection\Rounds;
use Psl\Iter;
use Psl\Vec;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\ComponentToolsTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Everything else that can be done with a task: a sheet that lists what its state allows.
 * What needs no more than a press is done from the list; what asks for something shows its small form in the same sheet.
 * The page's script sets what it shows and has it drawn again each time it is opened, so the list is never an old one.
 */
#[AsLiveComponent]
final class TaskMenu
{
    use DefaultActionTrait;
    use ComponentToolsTrait;

    // What the sheet can show in place of the list.
    public const array PARTS = ['waiting', 'details', 'date', 'delegate', 'delete', 'step'];

    // The task's id. It was checked by the controller of the address it came from.
    #[LiveProp]
    public string $task = '';

    // One of the parts, or nothing for the list.
    #[LiveProp(writable: true)]
    public string $showing = '';

    // The step the part `step` is about. Empty for a new one.
    #[LiveProp(writable: true)]
    public string $step = '';

    // Set anew by the page's script each time the sheet is opened: a form is then a new one, and not the one that was sent or left before.
    #[LiveProp(writable: true)]
    public string $opened = '';

    public function __construct(
        private readonly Rounds $rounds,
        private readonly People $people,
        private readonly CommandBus $commands,
        private readonly Security $security,
        private readonly TranslatorInterface $translator,
        private readonly UrlGeneratorInterface $urls,
        private readonly Dates $dates,
        private readonly Clock $clock,
    ) {}

    // Null once the task is gone: the sheet then has nothing to show, and the page closes the task.
    public function round(): ?Round
    {
        return $this->rounds->latestOf(Task\Id::fromString($this->task));
    }

    public function part(): string
    {
        return Iter\contains(self::PARTS, $this->showing) ? $this->showing : '';
    }

    /**
     * @return list<Person> Those a round can be handed to: everyone but the one it is handed to already.
     */
    public function hands(Round $round): array
    {
        $delegate = $round->delegate();
        $everyone = $this->people->all();

        return $delegate === null
            ? $everyone
            : Vec\filter($everyone, static fn(Person $person): bool => !$person->id()->equals($delegate));
    }

    #[LiveAction]
    public function notWaiting(): void
    {
        $this->press(new PutTaskBack($this->id(), $this->me()), 'tasks.said.not_waiting');
    }

    #[LiveAction]
    public function skip(): void
    {
        if (!$this->press(new SkipTask($this->id(), $this->me()), '')) {
            return;
        }

        $day = $this->round()?->day();

        $this->say($this->translator->trans('tasks.said.skipped', [
            'day' => $day === null ? '' : $this->dates->short($day, Day::containing($this->clock->now())),
        ]));
    }

    /**
     * @param string $to The id of the person the round is handed to. Empty gives it back to the task's people.
     */
    #[LiveAction]
    public function delegate(#[LiveArg] string $to = ''): void
    {
        $person = Household::of($this->people->all())->person($to);

        $this->press(
            new DelegateTask($this->id(), $person?->id(), $this->me()),
            $person === null ? 'tasks.said.given_back' : 'tasks.said.delegated',
        );
    }

    // A new task with what this one is. The page opens it in this one's place.
    #[LiveAction]
    public function copy(): void
    {
        $copy = Task\Id::generate();

        if ($this->press(new CloneTask($this->id(), $copy, $this->me()), 'tasks.said.cloned')) {
            $this->dispatchBrowserEvent('tasks:open', [
                'href' => $this->urls->generate('tasks_task', ['id' => $copy->asString()]),
            ]);
        }
    }

    #[LiveAction]
    public function close(): void
    {
        $this->press(new CloseTask($this->id(), $this->me()), 'tasks.said.closed');
    }

    #[LiveAction]
    public function reopen(): void
    {
        $this->press(new ReopenTask($this->id(), $this->me()), 'tasks.said.reopened');
    }

    // Asked for from the part that makes sure. The task goes with its history, and the page closes its place.
    #[LiveAction]
    public function delete(): void
    {
        $this->commands->dispatch(new DeleteTask($this->id()));

        $this->say($this->translator->trans('tasks.said.deleted'));
        $this->emit('tasks:changed', componentName: 'Tasks:Components:Overview');
        $this->dispatchBrowserEvent('tasks:shut');
        $this->dispatchBrowserEvent('tasks:open', ['href' => $this->urls->generate('tasks')]);
    }

    /**
     * Sends what a press in the list asks for, says what became of it and closes the sheet.
     *
     * @param string $said A translation key. Empty when the caller says it itself.
     *
     * @return bool Whether the task let it happen.
     */
    private function press(Command $command, string $said): bool
    {
        $done = true;

        try {
            $this->commands->dispatch($command);
        } catch (Refused) {
            $done = false;
        }

        if (!$done || $said !== '') {
            $this->say($this->translator->trans($done ? $said : 'tasks.said.refused'));
        }

        $this->showing = '';
        $this->emit('tasks:changed', componentName: 'Tasks:Components:Overview');
        $this->emit('tasks:changed', componentName: 'Tasks:Components:TaskView');
        $this->dispatchBrowserEvent('tasks:shut');

        return $done;
    }

    private function say(string $text): void
    {
        $this->dispatchBrowserEvent('message:show', ['text' => $text]);
    }

    private function id(): Task\Id
    {
        return Task\Id::fromString($this->task);
    }

    private function me(): Person\Id
    {
        $user = $this->security->getUser();

        return $user instanceof SignedIn ? $user->person() : throw new AccessDeniedException();
    }
}
