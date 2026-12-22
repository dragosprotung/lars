<?php

declare(strict_types=1);

namespace Lares\Tasks\Form;

use Lares\Core\Form\DayType;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Command\SetTaskWaiting\SetTaskWaiting;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Task;
use Psl\Str;
use Symfony\Component\Form\Attribute\AsFormType;
use Symfony\Component\Form\Attribute\FormField;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints as Constraint;

// What a round waits for and when to look at it again: both may be left empty.
#[AsFormType(options: ['csrf_token_id' => 'tasks_waiting'])]
final class Waiting
{
    #[Constraint\Length(max: 500)]
    #[FormField(TextType::class, [
        'label' => 'tasks.form.reason',
        'required' => false,
        'attr' => ['autofocus' => true, 'autocomplete' => 'off', 'maxlength' => 500],
    ])]
    public ?string $reason = null;

    #[FormField(DayType::class, [
        'label' => 'tasks.form.check_again',
        'required' => false,
    ])]
    public ?Day $checkAgain = null;

    public static function from(Round $round): self
    {
        $waiting = new self();
        $waiting->reason = $round->reason();
        $waiting->checkAgain = $round->checkAgain();

        return $waiting;
    }

    public function setWaiting(Task\Id $task, Person\Id $by): SetTaskWaiting
    {
        return new SetTaskWaiting($task, $by, Str\trim($this->reason ?? ''), $this->checkAgain);
    }
}
