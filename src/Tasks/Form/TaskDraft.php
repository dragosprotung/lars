<?php

declare(strict_types=1);

namespace Lares\Tasks\Form;

use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Command\AddTask\AddTask;
use Lares\Tasks\Command\EditTask\EditTask;
use Lares\Tasks\Command\SetReminders\SetReminders;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Model\Task\Priority;
use Lares\Tasks\Model\Task\Sharing;
use Psl\Str;
use Psl\Type;
use Psl\Vec;
use Symfony\Component\Validator\Constraints as Constraint;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

// A task as the editor holds it: what it is, when it is due, and when it comes back.
final class TaskDraft
{
    #[Constraint\NotBlank]
    #[Constraint\Length(max: Task::TITLE_MAX_LENGTH)]
    public ?string $title = null;

    #[Constraint\Length(max: 20_000)]
    public ?string $notes = null;

    public ?Day $day = null;

    public ?ClockTime $time = null;

    #[Constraint\Valid]
    public RepeatDraft $repeat;

    /** @var list<string> The ids of its people, in their order. Nobody means anyone. */
    public array $people = [];

    public Sharing $sharing = Sharing::Any;

    /** @var list<string> The ids of its tags. */
    public array $tags = [];

    public Priority $priority = Priority::None;

    #[Constraint\Range(min: 1, max: 365)]
    public ?int $takesDays = null;

    #[Constraint\Valid]
    public RemindersDraft $reminders;

    public function __construct()
    {
        $this->repeat = new RepeatDraft();
        $this->reminders = new RemindersDraft();
    }

    public static function from(Task $task, Day $today): self
    {
        $definition = $task->definition();
        $round = $task->round();

        $draft = new self();
        $draft->title = $definition->title;
        $draft->notes = $definition->notes;
        $draft->day = $round->day();
        $draft->time = $round->time();
        $draft->repeat = RepeatDraft::around($definition->repeat, $round->day() ?? $today);
        $draft->people = Vec\map($definition->people, static fn(Person\Id $person): string => $person->asString());
        $draft->sharing = $definition->sharing;
        $draft->tags = Vec\map($definition->tags, static fn(Tag\Id $tag): string => $tag->asString());
        $draft->priority = $definition->priority;
        $draft->takesDays = $definition->takesDays;
        $draft->reminders = RemindersDraft::from($task->reminders());

        return $draft;
    }

    /**
     * A new task: due today and the one's who writes it down, unless the short form already said otherwise.
     *
     * @param array<string, mixed> $carried What the short form held: `title`, `day` (as text, empty for none), `people`.
     */
    public static function startingAs(Person\Id $me, Day $today, array $carried = []): self
    {
        $draft = new self();
        $draft->day = $today;
        $draft->people = [$me->asString()];

        if (Type\string()->matches($carried['title'] ?? null)) {
            $draft->title = $carried['title'];
        }

        if (Type\string()->matches($carried['day'] ?? null)) {
            $draft->day = Str\length($carried['day']) === 10 ? Day::fromString($carried['day']) : null;
        }

        if (Type\vec(Type\string())->matches($carried['people'] ?? null)) {
            $draft->people = $carried['people'];
        }

        $draft->repeat = RepeatDraft::around(null, $draft->day ?? $today);

        return $draft;
    }

    #[Constraint\Callback]
    public function fits(ExecutionContextInterface $context): void
    {
        if ($this->day !== null) {
            return;
        }

        if ($this->repeat->kind !== RepeatKind::None) {
            $context
                ->buildViolation('tasks.form.repeating_needs_a_date')
                ->setTranslationDomain('messages')
                ->atPath('day')
                ->addViolation();
        }

        if ($this->time !== null) {
            $context
                ->buildViolation('tasks.form.time_needs_a_date')
                ->setTranslationDomain('messages')
                ->atPath('time')
                ->addViolation();
        }
    }

    public function addTask(Task\Id $task, Person\Id $by): AddTask
    {
        return new AddTask($task, $this->definition(), $this->day, $this->time, $by);
    }

    // When it reminds is the task's own setting, beside what it is: sent after the task is added or saved.
    public function setReminders(Task\Id $task): SetReminders
    {
        return $this->reminders->setReminders($task);
    }

    public function editTask(Task\Id $task, Person\Id $by): EditTask
    {
        return new EditTask($task, $this->definition(), $this->day, $this->time, $by);
    }

    private function definition(): Definition
    {
        $takesDays = $this->takesDays;

        return new Definition(
            Type\non_empty_string()->coerce(Str\trim($this->title ?? '')),
            Str\trim($this->notes ?? ''),
            $this->priority,
            Vec\map($this->people, Person\Id::fromString(...)),
            $this->sharing,
            Vec\map($this->tags, Tag\Id::fromString(...)),
            $this->day === null ? null : $this->repeat->rule($this->day),
            $takesDays !== null && $takesDays >= 1 ? $takesDays : null,
        );
    }
}
