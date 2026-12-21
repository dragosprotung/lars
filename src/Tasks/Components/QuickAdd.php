<?php

declare(strict_types=1);

namespace Lares\Tasks\Components;

use Lares\Core\Clock;
use Lares\Core\Command\CommandBus;
use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Form\QuickTask;
use Lares\Tasks\Form\QuickTaskType;
use Lares\Tasks\Model\Task;
use Override;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\ComponentToolsTrait;
use Symfony\UX\LiveComponent\ComponentWithFormTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;

// The short form for a new task: a title, a day and its people. It sits in a sheet, which it closes when the task is added.
#[AsLiveComponent]
final class QuickAdd
{
    use DefaultActionTrait;
    use ComponentWithFormTrait;
    use ComponentToolsTrait;

    private QuickTask $task;

    public function __construct(
        private readonly FormFactoryInterface $forms,
        private readonly Security $security,
        private readonly CommandBus $commands,
        private readonly Clock $clock,
        private readonly TranslatorInterface $translator,
    ) {
        $this->task = new QuickTask();
    }

    public function mount(): void
    {
        $this->task = $this->blank();
    }

    #[LiveAction]
    public function save(): void
    {
        $this->submitForm();

        $this->commands->dispatch($this->task->addTask(Task\Id::generate(), $this->signedIn()->person()));

        $this->emit('tasks:changed');
        $this->dispatchBrowserEvent('sheet:done');
        $this->dispatchBrowserEvent('message:show', ['text' => $this->translator->trans('tasks.said.added')]);

        $this->task = $this->blank();
        $this->resetForm();
    }

    // The trait declares it protected, and a class may not narrow that, final or not.
    // @mago-expect lint:no-protected-in-final
    #[Override]
    protected function instantiateForm(): FormInterface
    {
        return $this->forms->create(QuickTaskType::class, $this->task);
    }

    private function blank(): QuickTask
    {
        return QuickTask::startingAs($this->signedIn()->person(), Day::containing($this->clock->now()));
    }

    /**
     * The fields are sent with the form and not one by one as they change:
     * the day picker draws itself, and a field drawn again from the server in between would fold it.
     * It takes the place of the trait's own method, which asks for a new drawing on every change.
     */
    private function getDataModelValue(): string
    {
        return 'norender|*';
    }

    private function signedIn(): SignedIn
    {
        $user = $this->security->getUser();

        return $user instanceof SignedIn ? $user : throw new AccessDeniedException();
    }
}
