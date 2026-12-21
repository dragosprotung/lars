<?php

declare(strict_types=1);

namespace Lares\Tasks\Components\Menu;

use Lares\Core\Clock;
use Lares\Core\Command\Command;
use Lares\Core\Command\CommandBus;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Form\Completion;
use Lares\Tasks\Form\CompletionType;
use Lares\Tasks\Projection\Rounds;
use Override;
use Psl\Iter;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

// Done, with what a plain press does not say: who did it, on which day, and a note.
#[AsLiveComponent(template: '@src/Tasks/Components/Menu/MenuForm.html.twig')]
final class DetailsForm extends MenuForm
{
    private ?Completion $completion = null;

    public function __construct(
        FormFactoryInterface $forms,
        Rounds $rounds,
        CommandBus $commands,
        Security $security,
        TranslatorInterface $translator,
        private readonly Clock $clock,
    ) {
        parent::__construct($forms, $rounds, $commands, $security, $translator);
    }

    #[Override]
    public function button(): string
    {
        return 'tasks.task.done';
    }

    #[Override]
    protected function command(): Command
    {
        return $this->completion()->complete($this->id(), $this->me());
    }

    #[Override]
    protected function said(): string
    {
        return 'tasks.said.done';
    }

    // The trait declares it protected, and a class may not narrow that, final or not.
    #[Override]
    protected function instantiateForm(): FormInterface
    {
        return $this->forms->create(CompletionType::class, $this->completion());
    }

    // It starts as done today, by whoever looks when the round is theirs or anyone's, and otherwise by its first person.
    private function completion(): Completion
    {
        if ($this->completion !== null) {
            return $this->completion;
        }

        $me = $this->me();
        $people = $this->round()->people();
        $mine = $people === [] || Iter\any($people, static fn(Person\Id $one): bool => $one->equals($me));

        $this->completion = Completion::startingAs($mine ? $me : $people[0], Day::containing($this->clock->now()));

        return $this->completion;
    }
}
