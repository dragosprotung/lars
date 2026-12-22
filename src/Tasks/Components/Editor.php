<?php

declare(strict_types=1);

namespace Lares\Tasks\Components;

use Lares\Core\Calendar\Dates;
use Lares\Core\Clock;
use Lares\Core\Command\CommandBus;
use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Form\TaskDraft;
use Lares\Tasks\Form\TaskDraftType;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Refused;
use Lares\Tasks\Projection\Rounds;
use Override;
use Psl\Iter;
use Psl\Type;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveListener;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\ComponentToolsTrait;
use Symfony\UX\LiveComponent\ComponentWithFormTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * The editor: everything a task is, its date, and when it comes back, saved in one go.
 * It is drawn again as its fields change, so the repeat editor shows the fields of the chosen kind
 * and the next dates its rule gives. Steps are not here: they are changed where they are ticked.
 */
#[AsLiveComponent]
final class Editor
{
    use DefaultActionTrait;
    use ComponentWithFormTrait;
    use ComponentToolsTrait;

    // How many of the coming dates the repeat editor shows.
    private const int DATES_AHEAD = 3;

    // The task's id. Empty for a new one. The address it came from was checked by the controller.
    #[LiveProp]
    public string $task = '';

    /** @var array<string, mixed> What the short form held when "More" was pressed in it, for a new task. */
    #[LiveProp]
    public array $carried = [];

    private ?TaskDraft $draft = null;

    public function __construct(
        private readonly FormFactoryInterface $forms,
        private readonly Rounds $rounds,
        private readonly CommandBus $commands,
        private readonly Security $security,
        private readonly Clock $clock,
        private readonly Dates $dates,
        private readonly TranslatorInterface $translator,
        private readonly UrlGeneratorInterface $urls,
    ) {}

    public function isNew(): bool
    {
        return $this->task === '';
    }

    // A task that has ended keeps the date it ended with: the editor then does not ask for one.
    public function hasADate(): bool
    {
        return $this->round()?->isEnded() !== true;
    }

    /**
     * @return list<string> The dates after the task's own that the rule gives, as far as the form makes one.
     */
    public function nextDates(): array
    {
        $draft = $this->draft();
        $day = $draft->day;
        $rule = $day === null ? null : $draft->repeat->rule($day);
        $today = Day::containing($this->clock->now());
        $dates = [];

        while ($day !== null && $rule !== null && Iter\count($dates) < self::DATES_AHEAD) {
            $day = $rule->after($day);
            $dates[] = $this->dates->short($day, $today);
        }

        return $dates;
    }

    #[LiveAction]
    public function save(): void
    {
        $this->submitForm();

        $id = $this->isNew() ? Task\Id::generate() : Task\Id::fromString($this->task);
        $command = $this->isNew()
            ? $this->draft()->addTask($id, $this->me())
            : $this->draft()->editTask($id, $this->me());

        try {
            $this->commands->dispatch($command);
            $this->commands->dispatch($this->draft()->setReminders($id));
            $said = $this->isNew() ? 'tasks.said.added' : 'tasks.said.saved';
        } catch (Refused) {
            $said = 'tasks.said.refused';
        }

        $this->dispatchBrowserEvent('message:show', ['text' => $this->translator->trans($said)]);
        $this->emit('tasks:changed', componentName: 'Tasks:Components:Overview');
        $this->dispatchBrowserEvent('tasks:open', [
            'href' => $this->urls->generate('tasks_task', ['id' => $id->asString()]),
        ]);
    }

    // A tag was made in the sheet beside the form: it is among the choices now, and chosen.
    #[LiveListener('tags:changed')]
    public function tagged(#[LiveArg] string $tag = ''): void
    {
        $chosen = Type\vec(Type\string())->coerce($this->formValues['tags'] ?? []);

        if ($tag !== '' && !Iter\contains($chosen, $tag)) {
            $this->formValues['tags'] = [...$chosen, $tag];
        }
    }

    // The trait declares it protected, and a class may not narrow that, final or not.
    // @mago-expect lint:no-protected-in-final
    #[Override]
    protected function instantiateForm(): FormInterface
    {
        return $this->forms->create(TaskDraftType::class, $this->draft());
    }

    private function draft(): TaskDraft
    {
        if ($this->draft !== null) {
            return $this->draft;
        }

        $round = $this->round();
        $today = Day::containing($this->clock->now());

        $this->draft = $round === null
            ? TaskDraft::startingAs($this->me(), $today, $this->carried)
            : TaskDraft::from($round->task(), $today);

        return $this->draft;
    }

    // Null for a new task.
    private function round(): ?Round
    {
        if ($this->isNew()) {
            return null;
        }

        return $this->rounds->latestOf(Task\Id::fromString($this->task)) ?? throw new NotFoundHttpException();
    }

    private function me(): Person\Id
    {
        $user = $this->security->getUser();

        return $user instanceof SignedIn ? $user->person() : throw new AccessDeniedException();
    }
}
