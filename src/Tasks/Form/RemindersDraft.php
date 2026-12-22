<?php

declare(strict_types=1);

namespace Lares\Tasks\Form;

use Lares\Tasks\Command\SetReminders\SetReminders;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Reminders;
use Symfony\Component\Validator\Constraints as Constraint;

// When a task reminds, as the editor holds it. With the switch off the rest keeps what it holds, and says nothing.
final class RemindersDraft
{
    public bool $on = true;

    public bool $atDue = true;

    #[Constraint\Range(min: 1, max: 365)]
    public ?int $daysBefore = null;

    #[Constraint\Range(min: 1, max: 365)]
    public ?int $daysAfter = null;

    public bool $atStart = false;

    public static function from(Reminders $reminders): self
    {
        $draft = new self();
        $draft->on = $reminders->on;
        $draft->atDue = $reminders->atDue;
        $draft->daysBefore = $reminders->daysBefore;
        $draft->daysAfter = $reminders->daysAfter;
        $draft->atStart = $reminders->atStart;

        return $draft;
    }

    public function setReminders(Task\Id $task): SetReminders
    {
        $before = $this->daysBefore;
        $after = $this->daysAfter;

        return new SetReminders(
            $task,
            new Reminders(
                $this->on,
                $this->atDue,
                $before !== null && $before >= 1 ? $before : null,
                $after !== null && $after >= 1 ? $after : null,
                $this->atStart,
            ),
        );
    }
}
