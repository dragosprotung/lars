<?php

declare(strict_types=1);

namespace Lares\Tasks\Components;

use Lares\Core\Command\CommandBus;
use Lares\Tasks\Command\RemoveTag\RemoveTag;
use Lares\Tasks\Form\TagDraft;
use Lares\Tasks\Form\TagDraftType;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Projection\Tags;
use Override;
use Psl\Iter;
use Psl\Str;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\ComponentToolsTrait;
use Symfony\UX\LiveComponent\ComponentWithFormTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;

// A tag's name and colour: of one that is there, to change or remove it, or of a new one.
#[AsLiveComponent]
final class TagForm
{
    use DefaultActionTrait;
    use ComponentWithFormTrait;
    use ComponentToolsTrait;

    // The tag's id. Empty for a new one.
    #[LiveProp]
    public string $tag = '';

    private ?TagDraft $draft = null;

    public function __construct(
        private readonly FormFactoryInterface $forms,
        private readonly Tags $tags,
        private readonly CommandBus $commands,
        private readonly TranslatorInterface $translator,
    ) {}

    public function isNew(): bool
    {
        return $this->existing() === null;
    }

    #[LiveAction]
    public function save(): void
    {
        $this->submitForm();
        $this->refuseANameThatIsTaken();

        $existing = $this->existing();
        $id = $existing?->id() ?? Tag\Id::generate();

        $this->commands->dispatch($existing === null ? $this->draft()->addTag($id) : $this->draft()->changeTag($id));

        $this->say($existing === null ? 'tasks.said.tag_added' : 'tasks.said.tag_changed');
        $this->emit('tags:changed', ['tag' => $id->asString()]);
        $this->dispatchBrowserEvent('sheet:done');

        if ($existing === null) {
            $this->draft = new TagDraft();
            $this->resetForm();
        }
    }

    // The tag goes, from every task that has it too.
    #[LiveAction]
    public function remove(): void
    {
        $existing = $this->existing();

        if ($existing === null) {
            return;
        }

        $this->commands->dispatch(new RemoveTag($existing->id()));
        $this->say('tasks.said.tag_removed');
        $this->emit('tags:changed');
        $this->emit('tasks:changed', componentName: 'Tasks:Components:Overview');
    }

    // The trait declares it protected, and a class may not narrow that, final or not.
    // @mago-expect lint:no-protected-in-final
    #[Override]
    protected function instantiateForm(): FormInterface
    {
        return $this->forms->create(TagDraftType::class, $this->draft());
    }

    // Two tags of one name could not be told apart. The form says so at the name, as it does for any other rule.
    private function refuseANameThatIsTaken(): void
    {
        $name = Str\lowercase($this->draft()->named());
        $taken = Iter\any(
            $this->tags->all(),
            fn(Tag $tag): bool => Str\lowercase($tag->name()) === $name && $tag->id()->asString() !== $this->tag,
        );

        if (!$taken) {
            return;
        }

        $this
            ->getForm()
            ->get('name')
            ->addError(new FormError($this->translator->trans('tasks.tags.taken')));
        $this->formView = null;

        throw new UnprocessableEntityHttpException('The form was refused.');
    }

    private function say(string $key): void
    {
        $this->dispatchBrowserEvent('message:show', ['text' => $this->translator->trans($key)]);
    }

    private function existing(): ?Tag
    {
        return Iter\search($this->tags->all(), fn(Tag $tag): bool => $tag->id()->asString() === $this->tag);
    }

    private function draft(): TagDraft
    {
        $existing = $this->existing();
        $this->draft ??= $existing === null ? new TagDraft() : TagDraft::from($existing);

        return $this->draft;
    }
}
