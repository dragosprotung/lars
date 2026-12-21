<?php

declare(strict_types=1);

namespace Lares\Tasks\Components\Menu;

use Lares\Core\Command\Command;
use Lares\Tasks\Command\ArrangeSteps\ArrangeSteps;
use Lares\Tasks\Command\RemoveStep\RemoveStep;
use Lares\Tasks\Form\StepDraft;
use Lares\Tasks\Form\StepDraftType;
use Lares\Tasks\Model\Step;
use Override;
use Psl\Iter;
use Psl\Vec;
use Symfony\Component\Form\FormInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

// A step of the open round: a new one, or one that is there to be changed, moved or removed.
#[AsLiveComponent]
final class StepForm extends MenuForm
{
    // The step's id. Empty for a new one.
    #[LiveProp]
    public string $step = '';

    private ?StepDraft $draft = null;

    public function isNew(): bool
    {
        return $this->existing() === null;
    }

    #[Override]
    public function button(): string
    {
        return $this->isNew() ? 'tasks.menu.step_add' : 'tasks.menu.step_save';
    }

    // Whether it can go further up, and further down.
    public function canMove(int $by): bool
    {
        $steps = $this->round()->steps();
        $place = $this->place();

        return $place !== null && ($place + $by) >= 0 && ($place + $by) < Iter\count($steps);
    }

    #[LiveAction]
    public function up(): void
    {
        $this->move(-1);
    }

    #[LiveAction]
    public function down(): void
    {
        $this->move(1);
    }

    #[LiveAction]
    public function remove(): void
    {
        $step = $this->existing();

        if ($step !== null) {
            $this->send(new RemoveStep($this->id(), $step->id()), 'tasks.said.step_removed');
        }

        $this->dispatchBrowserEvent('sheet:done');
    }

    #[Override]
    protected function command(): Command
    {
        $step = $this->existing();

        return $step === null
            ? $this->draft()->addStep($this->id(), Step\Id::generate())
            : $this->draft()->changeStep($this->id(), $step->id());
    }

    #[Override]
    protected function said(): string
    {
        return $this->isNew() ? 'tasks.said.step_added' : 'tasks.said.step_changed';
    }

    // The trait declares it protected, and a class may not narrow that, final or not.
    #[Override]
    protected function instantiateForm(): FormInterface
    {
        return $this->forms->create(StepDraftType::class, $this->draft());
    }

    // The step changes places with the one above or below it; the sheet stays open, to move it further.
    private function move(int $by): void
    {
        $steps = $this->round()->steps();
        $place = $this->place();

        if ($place === null || !$this->canMove($by)) {
            return;
        }

        $order = Vec\map($steps, static fn(Step $step): Step\Id => $step->id());
        [$order[$place], $order[$place + $by]] = [$order[$place + $by], $order[$place]];

        $this->send(new ArrangeSteps($this->id(), $order), 'tasks.said.step_moved');
    }

    private function place(): ?int
    {
        foreach ($this->round()->steps() as $place => $step) {
            if ($step->id()->asString() === $this->step) {
                return $place;
            }
        }

        return null;
    }

    private function existing(): ?Step
    {
        return Iter\search($this->round()->steps(), fn(Step $step): bool => $step->id()->asString() === $this->step);
    }

    private function draft(): StepDraft
    {
        $existing = $this->existing();
        $this->draft ??= $existing === null ? new StepDraft() : StepDraft::from($existing);

        return $this->draft;
    }
}
