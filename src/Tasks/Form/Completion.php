<?php

declare(strict_types=1);

namespace Lares\Tasks\Form;

use Lares\Core\Form\DayType;
use Lares\Core\Form\PersonType;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Command\CompleteTask\CompleteTask;
use Lares\Tasks\Model\Task;
use Psl\Str;
use Symfony\Component\Form\Attribute\AsFormType;
use Symfony\Component\Form\Attribute\FormField;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Validator\Constraints as Constraint;

// A round that was done, with what a plain tick does not say: who did it, on which day, and a note.
#[AsFormType(options: ['csrf_token_id' => 'tasks_completion'])]
final class Completion
{
    #[Constraint\NotBlank]
    #[FormField(PersonType::class, [
        'label' => 'tasks.form.who',
        'placeholder' => null,
    ])]
    public ?string $who = null;

    #[Constraint\NotNull]
    #[FormField(DayType::class, [
        'label' => 'tasks.form.done_on',
    ])]
    public ?Day $day = null;

    #[Constraint\Length(max: 2000)]
    #[FormField(TextareaType::class, [
        'label' => 'tasks.form.note',
        'required' => false,
        'attr' => ['rows' => 2, 'maxlength' => 2000],
    ])]
    public ?string $note = null;

    public static function startingAs(Person\Id $who, Day $today): self
    {
        $completion = new self();
        $completion->who = $who->asString();
        $completion->day = $today;

        return $completion;
    }

    public function complete(Task\Id $task, Person\Id $by): CompleteTask
    {
        return new CompleteTask(
            $task,
            Person\Id::fromString($this->who ?? ''),
            $by,
            $this->day,
            Str\trim($this->note ?? ''),
        );
    }
}
