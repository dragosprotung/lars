<?php

declare(strict_types=1);

namespace Lares\Tasks\Form;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Command\CompleteTask\CompleteTask;
use Lares\Tasks\Model\Task;
use Psl\Str;
use Symfony\Component\Validator\Constraints as Constraint;

// A round that was done, with what a plain tick does not say: who did it, on which day, and a note.
final class Completion
{
    #[Constraint\NotBlank]
    public ?string $who = null;

    #[Constraint\NotNull]
    public ?Day $day = null;

    #[Constraint\Length(max: 2000)]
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
