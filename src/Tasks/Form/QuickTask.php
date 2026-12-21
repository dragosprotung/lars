<?php

declare(strict_types=1);

namespace Lares\Tasks\Form;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Command\AddTask\AddTask;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Definition;
use Psl\Str;
use Psl\Type;
use Psl\Vec;
use Symfony\Component\Validator\Constraints as Constraint;

// What the short form for a new task holds: enough to write it down, with the rest left for the editor.
final class QuickTask
{
    #[Constraint\NotBlank]
    #[Constraint\Length(max: Task::TITLE_MAX_LENGTH)]
    public ?string $title = null;

    public ?Day $day = null;

    /** @var list<string> The ids of its people. Nobody means anyone. */
    public array $people = [];

    // A new task starts as due today and as the one's who writes it down.
    public static function startingAs(Person\Id $me, Day $today): self
    {
        $task = new self();
        $task->day = $today;
        $task->people = [$me->asString()];

        return $task;
    }

    public function addTask(Task\Id $task, Person\Id $by): AddTask
    {
        return new AddTask(
            $task,
            new Definition(
                Type\non_empty_string()->coerce(Str\trim($this->title ?? '')),
                people: Vec\map($this->people, Person\Id::fromString(...)),
            ),
            $this->day,
            null,
            $by,
        );
    }
}
