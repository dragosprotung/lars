<?php

declare(strict_types=1);

namespace Lares\Tasks\Components\Menu;

use Lares\Core\Command\Command;
use Lares\Core\Command\CommandBus;
use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Refused;
use Lares\Tasks\Projection\Rounds;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\ComponentToolsTrait;
use Symfony\UX\LiveComponent\ComponentWithFormTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * One of the small forms of a task's menu. Each asks for a little, sends one command and closes the sheet it sits in.
 * The list and the task that is open hear of it and draw themselves again.
 */
abstract class MenuForm
{
    use DefaultActionTrait;
    use ComponentWithFormTrait;
    use ComponentToolsTrait;

    // The task's id. It was checked by the controller of the address it came from.
    #[LiveProp]
    public string $task = '';

    public function __construct(
        protected readonly FormFactoryInterface $forms,
        protected readonly Rounds $rounds,
        private readonly CommandBus $commands,
        private readonly Security $security,
        private readonly TranslatorInterface $translator,
    ) {}

    #[LiveAction]
    public function save(): void
    {
        $this->submitForm();
        $this->send($this->command(), $this->said());
        $this->dispatchBrowserEvent('sheet:done');
    }

    // What the button that sends the form is called: a translation key.
    abstract public function button(): string;

    // The command the form's content makes, once it has been checked.
    abstract protected function command(): Command;

    // What to say once it is done: a translation key.
    abstract protected function said(): string;

    protected function send(Command $command, string $said): void
    {
        try {
            $this->commands->dispatch($command);
            $text = $this->translator->trans($said);
        } catch (Refused) {
            $text = $this->translator->trans('tasks.said.refused');
        }

        $this->dispatchBrowserEvent('message:show', ['text' => $text]);
        $this->emit('tasks:changed', componentName: 'Tasks:Components:Overview');
        $this->emit('tasks:changed', componentName: 'Tasks:Components:TaskView');
    }

    protected function id(): Task\Id
    {
        return Task\Id::fromString($this->task);
    }

    protected function round(): Round
    {
        return $this->rounds->latestOf($this->id()) ?? throw new NotFoundHttpException();
    }

    protected function me(): Person\Id
    {
        $user = $this->security->getUser();

        return $user instanceof SignedIn ? $user->person() : throw new AccessDeniedException();
    }

    /**
     * The fields are sent with the form and not one by one as they change: the day picker draws itself.
     * It takes the place of the trait's own method, which asks for a new drawing on every change.
     */
    private function getDataModelValue(): string
    {
        return 'norender|*';
    }
}
