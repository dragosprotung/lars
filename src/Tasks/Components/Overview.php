<?php

declare(strict_types=1);

namespace Lares\Tasks\Components;

use Lares\Core\Clock;
use Lares\Core\Infrastructure\Security\SignedIn;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Household;
use Lares\Core\Model\Person;
use Lares\Core\Projection\People;
use Lares\Tasks\Components\Overview\Finding;
use Lares\Tasks\Components\Overview\Ticking;
use Lares\Tasks\Components\Overview\Wording;
use Lares\Tasks\Controller\OverviewController;
use Lares\Tasks\Model;
use Lares\Tasks\Model\Filter;
use Lares\Tasks\Model\Filter\Conditions;
use Lares\Tasks\Model\Overview\Part;
use Lares\Tasks\Model\Overview\Row;
use Lares\Tasks\Model\Overview\Whose;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Projection\Rounds;
use Psl\Iter;
use Psl\Str;
use Psl\Vec;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveListener;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\ComponentToolsTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * The overview: what is to do, grouped by when, for whoever is looking.
 * It draws itself again once a minute and when someone comes back to it, so two phones agree.
 */
#[AsLiveComponent]
final class Overview
{
    use DefaultActionTrait;
    use ComponentToolsTrait;

    public const string EVERYONE = 'everyone';

    // Whose tasks are listed: nothing for one's own and anyone's, `everyone`, or the id of one other person.
    #[LiveProp(writable: true, url: true)]
    public string $whose = '';

    // Whether what was done today is listed too.
    #[LiveProp(writable: true, url: true)]
    public bool $done = false;

    // The words the list is searched for.
    #[LiveProp(writable: true, url: true)]
    public string $q = '';

    // The ids of the tags the list is narrowed down to, with commas between them.
    #[LiveProp(writable: true, url: true)]
    public string $tags = '';

    // The states the list is narrowed down to, with commas between them. None: everything that has not ended.
    #[LiveProp(writable: true, url: true)]
    public string $states = '';

    // Due within that many days from today. Nothing for no such limit.
    #[LiveProp(writable: true, url: true)]
    public string $within = '';

    // Due on that day or later, and on that day or earlier: each written as 2026-12-20, or nothing.
    #[LiveProp(writable: true, url: true)]
    public string $from = '';

    #[LiveProp(writable: true, url: true)]
    public string $until = '';

    // Whether the search field and the filters are shown: on the phone both are hidden until asked for.
    #[LiveProp(writable: true)]
    public bool $searching = false;

    // The task whose tick waits to hear who did it.
    #[LiveProp]
    public string $asking = '';

    /** @var list<string> The months and years of what lies further off that are unfolded, by the key of their part. */
    #[LiveProp]
    public array $unfolded = [];

    private ?Household $household = null;

    public function __construct(
        private readonly Rounds $rounds,
        private readonly People $people,
        private readonly Clock $clock,
        private readonly Security $security,
        private readonly Wording $wording,
        private readonly Ticking $ticking,
        private readonly UrlGeneratorInterface $urls,
        private readonly Finding $find,
    ) {}

    public function overview(): Model\Overview
    {
        $now = $this->clock->now();
        $conditions = $this->conditions();

        // What has ended is read only when it is asked for; otherwise what was done today is, for the switch.
        $ended = match (true) {
            $conditions->wantsEnded() => $this->rounds->ended(),
            $conditions->narrows() => [],
            default => $this->rounds->doneOn(Day::containing($now)),
        };

        $overview = Model\Overview::of($this->rounds->open(), $ended, $this->listed(), $conditions, $now);

        return $this->done || $conditions->wantsEnded() ? $overview : $overview->withoutDone();
    }

    // What the list is narrowed down to, as the address has it.
    public function conditions(): Conditions
    {
        return $this->find->conditions(
            $this->q,
            $this->tags,
            $this->states,
            [$this->within, $this->from, $this->until],
            $this->whose,
        );
    }

    // The saved filters, the tags and the states to choose from, and which of them are chosen.
    public function finding(): Finding
    {
        return $this->find;
    }

    /**
     * @return list<Filter> The household's saved filters, and the own ones of whoever looks.
     */
    public function filters(): array
    {
        return $this->find->filters($this->me());
    }

    // The search field and the filters are shown, or put away again.
    #[LiveAction]
    public function search(): void
    {
        $this->searching = !$this->searching;
    }

    // Narrows the list down by one more tag or state, or no longer by it.
    #[LiveAction]
    public function toggle(#[LiveArg] string $in, #[LiveArg] string $value): void
    {
        if ($in === 'tags') {
            $this->tags = Finding::toggled($this->tags, $value);
        }

        if ($in === 'states') {
            $this->states = Finding::toggled($this->states, $value);
        }
    }

    // A saved filter is pressed: the list is narrowed down as it says. Pressed again, it no longer is.
    #[LiveAction]
    public function apply(#[LiveArg] string $filter): void
    {
        $saved = Iter\search($this->filters(), static fn(Filter $one): bool => $one->id()->asString() === $filter);

        if ($saved === null || $saved->conditions()->isSameAs($this->conditions())) {
            $this->clear();
            $this->whose = '';

            return;
        }

        $conditions = $saved->conditions();
        $this->q = $conditions->text;
        $this->tags = Str\join($conditions->tags, glue: ',');
        $this->states = Str\join(
            Vec\map($conditions->states, static fn(State $state): string => $state->value),
            glue: ',',
        );
        $this->within = $conditions->withinDays === null ? '' : (string) $conditions->withinDays;
        $this->from = $conditions->from?->asString() ?? '';
        $this->until = $conditions->until?->asString() ?? '';
        $this->whose = $conditions->whose;
    }

    // Everything the list is narrowed down by is let go. Whose tasks it lists stays as it is.
    #[LiveAction]
    public function clear(): void
    {
        [$this->q, $this->tags, $this->states, $this->within, $this->from, $this->until] = ['', '', '', '', '', ''];
    }

    #[LiveAction]
    public function forget(#[LiveArg] string $filter): void
    {
        $this->find->forget($filter, $this->me());
    }

    // A filter was saved: it is among the chips now.
    #[LiveListener('filters:changed')]
    public function saved(): void {}

    // The words for a row's marks, its tags and a month.
    public function words(): Wording
    {
        return $this->wording;
    }

    // Whether the list is the one's who is looking: also when the address names someone the house does not know.
    public function isMine(): bool
    {
        return $this->listed()->person()?->equals($this->me()) === true;
    }

    /**
     * @return list<Person> Everyone but the one who is looking: each has a list of their own to switch to.
     */
    public function others(): array
    {
        return $this->household()->without($this->me());
    }

    /**
     * @return list<Person> Whose a row is, when that is worth drawing: not for what is only one's own.
     */
    public function faces(Row $row): array
    {
        $people = $row->people();

        if (Iter\count($people) === 1 && $people[0]->equals($this->me())) {
            return [];
        }

        return $this->household()->known($people);
    }

    /**
     * @return list<Person> Those to choose from when a tick asks who did it. Empty when this row is not asking.
     */
    public function askable(Row $row): array
    {
        if ($row->step !== null || $row->done || $row->task()->id()->asString() !== $this->asking) {
            return [];
        }

        $people = $this->household()->known($row->round->people());
        $me = $this->household()->person($this->me()->asString());

        // What each of its people has to do, nobody else can do for them.
        return $me === null || $row->round->needsEveryone() ? $people : [...$people, $me];
    }

    // Where a row's task opens.
    public function link(Row $row): string
    {
        return $this->address($row->round);
    }

    public function isUnfolded(Part $part): bool
    {
        return Iter\contains($this->unfolded, $part->key());
    }

    #[LiveAction]
    public function unfold(#[LiveArg] string $part): void
    {
        $this->unfolded = Iter\contains($this->unfolded, $part)
            ? Vec\filter($this->unfolded, static fn(string $one): bool => $one !== $part)
            : [...$this->unfolded, $part];
    }

    /**
     * A row's box was pressed: the round is done, or one step of it.
     *
     * @param string $who The id of who did it, once the row has asked.
     */
    #[LiveAction]
    public function tick(#[LiveArg] string $task, #[LiveArg] string $step = '', #[LiveArg] string $who = ''): void
    {
        // Looked up among what is open, so a round that someone else ended in the meantime is not found.
        $round = Iter\search(
            $this->rounds->open(),
            static fn(Round $round): bool => $round->task()->id()->asString() === $task,
        );

        if ($round === null) {
            $this->say($this->ticking->gone());

            return;
        }

        if ($step !== '') {
            $this->say($this->ticking->step($round, $step, $this->me()));

            return;
        }

        $said = $this->ticking->round($round, $this->household()->person($who)?->id(), $this->me(), $this->household());

        $this->asking = $said === null ? $task : '';

        if ($said !== null) {
            $this->say($said, $round);
        }
    }

    // The row that asked who did it is left alone after all.
    #[LiveAction]
    public function leave(): void
    {
        $this->asking = '';
    }

    // Something about a task changed elsewhere on the page: the list is drawn again.
    #[LiveListener('tasks:changed')]
    public function changed(): void {}

    /**
     * Says what became of a press, and has the task that is open beside the list drawn again.
     *
     * @param null|Round $of The round that was pressed: the message then leads to its task, which may have left the list.
     */
    private function say(string $text, ?Round $of = null): void
    {
        $this->dispatchBrowserEvent('message:show', [
            'text' => $text,
            ...(
                $of === null
                    ? []
                    : [
                        'href' => $this->address($of),
                        'label' => $this->wording->open(),
                        'frame' => OverviewController::FRAME,
                    ]
            ),
        ]);
        $this->emit('tasks:changed', componentName: 'Tasks:Components:TaskView');
    }

    // The address of a round's task. It carries whose tasks are listed, so the list is the same when it is opened afresh.
    private function address(Round $round): string
    {
        return $this->urls->generate('tasks_task', [
            'id' => $round->task()->id()->asString(),
            'whose' => $this->whose === '' ? null : $this->whose,
            'done' => $this->done ? '1' : null,
        ]);
    }

    private function listed(): Whose
    {
        if ($this->whose === self::EVERYONE) {
            return Whose::everyone();
        }

        $person = $this->household()->person($this->whose);
        $me = $this->me();

        return $person === null || $person->id()->equals($me) ? Whose::mine($me) : Whose::of($person->id());
    }

    private function household(): Household
    {
        $this->household ??= Household::of($this->people->all());

        return $this->household;
    }

    private function me(): Person\Id
    {
        $user = $this->security->getUser();

        return $user instanceof SignedIn ? $user->person() : throw new AccessDeniedException();
    }
}
