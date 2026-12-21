<?php

declare(strict_types=1);

namespace Lares\Tasks\Form;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Repeat;
use Lares\Tasks\Model\Repeat\DayOfMonth;
use Lares\Tasks\Model\Repeat\Every;
use Lares\Tasks\Model\Repeat\Nth;
use Lares\Tasks\Model\Repeat\NthWeekday;
use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Repeat\Weekdays;
use Lares\Tasks\Model\Repeat\Yearly;
use Psl\DateTime\Exception\UnexpectedValueException;
use Psl\DateTime\Weekday;
use Symfony\Component\Validator\Constraints as Constraint;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * When a task comes back, as the editor holds it: the kind that is chosen, and the fields of every kind.
 * Only the chosen kind's fields count. The others keep what they hold, so switching back and forth loses nothing.
 */
final class RepeatDraft
{
    public RepeatKind $kind = RepeatKind::None;

    #[Constraint\Range(min: 1, max: 999)]
    public ?int $count = 1;

    public Unit $unit = Unit::Weeks;

    // Whether the next round is counted from the day this one was done, and not from the day it was due.
    public bool $fromCompletion = false;

    /** @var list<Weekday> */
    public array $weekdays = [];

    public Nth $nth = Nth::First;

    public Weekday $weekday = Weekday::Monday;

    #[Constraint\Range(min: 1, max: 31)]
    public ?int $dayOfMonth = 1;

    #[Constraint\Range(min: 1, max: 12)]
    public ?int $month = 1;

    #[Constraint\Range(min: 1, max: 31)]
    public ?int $dayOfYear = 1;

    /**
     * The task's rule, with the fields of the other kinds filled from its day, so that each kind starts as that day's.
     *
     * @param Day $day The task's date, or today for a task that has none.
     */
    public static function around(?Repeat $rule, Day $day): self
    {
        $draft = new self();
        $draft->weekdays = [$day->weekday()];
        $draft->weekday = $day->weekday();
        $draft->nth = match (true) {
            $day->day <= 7 => Nth::First,
            $day->day <= 14 => Nth::Second,
            $day->day <= 21 => Nth::Third,
            $day->day <= 28 => Nth::Fourth,
            default => Nth::Last,
        };
        $draft->dayOfMonth = $day->day;
        $draft->month = $day->month;
        $draft->dayOfYear = $day->day;

        if ($rule !== null) {
            $draft->take($rule);
        }

        return $draft;
    }

    /**
     * The rule the chosen kind's fields make. Null when the task does not repeat, or while those fields do not make one.
     *
     * @param Day $start The day a rule that counts starts from: the task's date.
     */
    public function rule(Day $start): ?Repeat
    {
        try {
            return match ($this->kind) {
                RepeatKind::None => null,
                RepeatKind::Every => $this->count === null || $this->count < 1
                    ? null
                    : new Every($this->count, $this->unit, $start, $this->fromCompletion),
                RepeatKind::Weekdays => $this->weekdays === [] ? null : new Weekdays(...$this->weekdays),
                RepeatKind::NthWeekday => new NthWeekday($this->nth, $this->weekday),
                RepeatKind::DayOfMonth => $this->dayOfMonth === null || $this->dayOfMonth < 1 || $this->dayOfMonth > 31
                    ? null
                    : new DayOfMonth($this->dayOfMonth),
                RepeatKind::Yearly => $this->month === null || $this->dayOfYear === null
                    ? null
                    : new Yearly($this->month, $this->dayOfYear),
            };
        } catch (UnexpectedValueException) {
            return null;
        }
    }

    // The chosen kind and its fields become the rule's.
    private function take(Repeat $rule): void
    {
        if ($rule instanceof Every) {
            $this->kind = RepeatKind::Every;
            $this->count = $rule->count;
            $this->unit = $rule->unit;
            $this->fromCompletion = $rule->fromCompletion;
        }

        if ($rule instanceof Weekdays) {
            $this->kind = RepeatKind::Weekdays;
            $this->weekdays = $rule->weekdays;
        }

        if ($rule instanceof NthWeekday) {
            $this->kind = RepeatKind::NthWeekday;
            $this->nth = $rule->nth;
            $this->weekday = $rule->weekday;
        }

        if ($rule instanceof DayOfMonth) {
            $this->kind = RepeatKind::DayOfMonth;
            $this->dayOfMonth = $rule->day;
        }

        if ($rule instanceof Yearly) {
            $this->kind = RepeatKind::Yearly;
            $this->month = $rule->month;
            $this->dayOfYear = $rule->day;
        }
    }

    #[Constraint\Callback]
    public function makesARule(ExecutionContextInterface $context): void
    {
        if ($this->kind === RepeatKind::None || $this->rule(Day::of(2024, 1, 1)) !== null) {
            return;
        }

        $context
            ->buildViolation('tasks.form.repeat_incomplete.' . $this->kind->value)
            ->setTranslationDomain('messages')
            ->atPath(match ($this->kind) {
                RepeatKind::Weekdays => 'weekdays',
                RepeatKind::DayOfMonth => 'dayOfMonth',
                RepeatKind::Yearly => 'dayOfYear',
                default => 'count',
            })
            ->addViolation();
    }
}
