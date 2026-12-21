<?php

declare(strict_types=1);

namespace Lares\Tasks\Components\Menu;

use Lares\Core\Command\Command;
use Lares\Tasks\Form\Waiting;
use Lares\Tasks\Form\WaitingType;
use Override;
use Symfony\Component\Form\FormInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

// Sets a round to waiting, with what it waits for and the day to look at it again.
#[AsLiveComponent(template: '@src/Tasks/Components/Menu/MenuForm.html.twig')]
final class WaitingForm extends MenuForm
{
    private ?Waiting $waiting = null;

    #[Override]
    public function button(): string
    {
        return 'tasks.menu.waiting';
    }

    #[Override]
    protected function command(): Command
    {
        return $this->waiting()->setWaiting($this->id(), $this->me());
    }

    #[Override]
    protected function said(): string
    {
        return 'tasks.said.waiting';
    }

    // The trait declares it protected, and a class may not narrow that, final or not.
    #[Override]
    protected function instantiateForm(): FormInterface
    {
        return $this->forms->create(WaitingType::class, $this->waiting());
    }

    private function waiting(): Waiting
    {
        $this->waiting ??= Waiting::from($this->round());

        return $this->waiting;
    }
}
