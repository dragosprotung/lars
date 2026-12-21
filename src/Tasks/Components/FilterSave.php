<?php

declare(strict_types=1);

namespace Lares\Tasks\Components;

use Lares\Core\Command\CommandBus;
use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Model\Person;
use Lares\Tasks\Command\SaveFilter\SaveFilter;
use Lares\Tasks\Components\Overview\Finding;
use Lares\Tasks\Form\FilterDraft;
use Lares\Tasks\Form\FilterDraftType;
use Lares\Tasks\Model\Filter;
use Override;
use Psl\Type;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\ComponentToolsTrait;
use Symfony\UX\LiveComponent\ComponentWithFormTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;

// Saves the way the overview is narrowed down right now under a name: for the household, or for oneself.
#[AsLiveComponent]
final class FilterSave
{
    use DefaultActionTrait;
    use ComponentWithFormTrait;
    use ComponentToolsTrait;

    /**
     * What the overview is narrowed down to, as its address writes it: `q`, `tags`, `states`, `within`, `from`, `until`, `whose`.
     * The overview hands it over anew each time it changes.
     *
     * @var array<string, mixed>
     */
    #[LiveProp(updateFromParent: true)]
    public array $kept = [];

    private FilterDraft $draft;

    public function __construct(
        private readonly FormFactoryInterface $forms,
        private readonly Security $security,
        private readonly CommandBus $commands,
        private readonly Finding $find,
        private readonly TranslatorInterface $translator,
    ) {
        $this->draft = new FilterDraft();
    }

    #[LiveAction]
    public function save(): void
    {
        $this->submitForm();

        $kept = Type\dict(Type\string(), Type\string())->coerce($this->kept);
        $conditions = $this->find->conditions(
            $kept['q'] ?? '',
            $kept['tags'] ?? '',
            $kept['states'] ?? '',
            [$kept['within'] ?? '', $kept['from'] ?? '', $kept['until'] ?? ''],
            $kept['whose'] ?? '',
        );

        $this->commands->dispatch(
            new SaveFilter(
                Filter\Id::generate(),
                $this->draft->named(),
                $conditions,
                $this->draft->onlyMine ? $this->me() : null,
            ),
        );

        $this->dispatchBrowserEvent('message:show', ['text' => $this->translator->trans('tasks.said.filter_saved')]);
        $this->emit('filters:changed', componentName: 'Tasks:Components:Overview');

        $this->draft = new FilterDraft();
        $this->resetForm();
    }

    // The trait declares it protected, and a class may not narrow that, final or not.
    // @mago-expect lint:no-protected-in-final
    #[Override]
    protected function instantiateForm(): FormInterface
    {
        return $this->forms->create(FilterDraftType::class, $this->draft);
    }

    // The name is sent with the form and not as it is typed: the overview around it is drawn again often enough.
    private function getDataModelValue(): string
    {
        return 'norender|*';
    }

    private function me(): Person\Id
    {
        $user = $this->security->getUser();

        return $user instanceof SignedIn ? $user->person() : throw new AccessDeniedException();
    }
}
