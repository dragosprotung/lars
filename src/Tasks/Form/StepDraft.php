<?php

declare(strict_types=1);

namespace Lares\Tasks\Form;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Command\AddStep\AddStep;
use Lares\Tasks\Command\ChangeStep\ChangeStep;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;
use Psl\Str;
use Psl\Type;
use Symfony\Component\Validator\Constraints as Constraint;

// A step as its form holds it: a title, and maybe a person and a day of its own.
final class StepDraft
{
    #[Constraint\NotBlank]
    #[Constraint\Length(max: Step::TITLE_MAX_LENGTH)]
    public ?string $title = null;

    // Nobody: the step follows its round's people.
    public ?string $person = null;

    // None: the step follows its round's date.
    public ?Day $day = null;

    public static function from(Step $step): self
    {
        $draft = new self();
        $draft->title = $step->title();
        $draft->person = $step->person()?->asString();
        $draft->day = $step->day();

        return $draft;
    }

    public function addStep(Task\Id $task, Step\Id $step): AddStep
    {
        return new AddStep($task, $step, $this->titled(), $this->whose(), $this->day);
    }

    public function changeStep(Task\Id $task, Step\Id $step): ChangeStep
    {
        return new ChangeStep($task, $step, $this->titled(), $this->whose(), $this->day);
    }

    /**
     * @return non-empty-string
     */
    private function titled(): string
    {
        return Type\non_empty_string()->coerce(Str\trim($this->title ?? ''));
    }

    private function whose(): ?Person\Id
    {
        return $this->person === null || $this->person === '' ? null : Person\Id::fromString($this->person);
    }
}
