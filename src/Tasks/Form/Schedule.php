<?php

declare(strict_types=1);

namespace Lares\Tasks\Form;

use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Command\RescheduleTask\RescheduleTask;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Task;
use Symfony\Component\Validator\Constraints as Constraint;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

// Another date for a round. What the task itself would refuse is said at the field it is about.
final class Schedule
{
    public ?Day $day = null;

    public ?ClockTime $time = null;

    // Whether the task repeats: it then needs a date to count from.
    private bool $repeats = false;

    public static function from(Round $round): self
    {
        $schedule = new self();
        $schedule->day = $round->day();
        $schedule->time = $round->time();
        $schedule->repeats = $round->repeats();

        return $schedule;
    }

    #[Constraint\Callback]
    public function fits(ExecutionContextInterface $context): void
    {
        if ($this->day !== null) {
            return;
        }

        if ($this->repeats) {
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

    public function reschedule(Task\Id $task, Person\Id $by): RescheduleTask
    {
        return new RescheduleTask($task, $this->day, $this->time, $by);
    }
}
