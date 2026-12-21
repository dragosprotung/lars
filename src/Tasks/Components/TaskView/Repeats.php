<?php

declare(strict_types=1);

namespace Lares\Tasks\Components\TaskView;

use IntlListFormatter;
use Lares\Core\Calendar\Dates;
use Lares\Core\Model\House;
use Lares\Tasks\Model\Repeat;
use Lares\Tasks\Model\Repeat\DayOfMonth;
use Lares\Tasks\Model\Repeat\Every;
use Lares\Tasks\Model\Repeat\NthWeekday;
use Lares\Tasks\Model\Repeat\Weekdays;
use Lares\Tasks\Model\Repeat\Yearly;
use Psl\DateTime\Weekday;
use Psl\Iter;
use Psl\Str;
use Psl\Vec;
use Symfony\Component\Translation\LocaleSwitcher;
use Symfony\Contracts\Translation\TranslatorInterface;

// Says in words when a task comes back: "Every 2 weeks", "On the second Saturday of the month".
final readonly class Repeats
{
    public function __construct(
        private TranslatorInterface $translator,
        private Dates $dates,
        private LocaleSwitcher $locale,
    ) {}

    public function inWords(Repeat $repeat): string
    {
        return match (true) {
            $repeat instanceof Every => $this->every($repeat),
            $repeat instanceof Weekdays => $this->weekdays($repeat),
            $repeat instanceof NthWeekday => $this->translator->trans('tasks.repeat.nth', [
                'nth' => $repeat->nth->value,
                'weekday' => $this->dates->weekday($repeat->weekday),
            ]),
            $repeat instanceof DayOfMonth => $repeat->day >= 31
                ? $this->translator->trans('tasks.repeat.last_day')
                : $this->translator->trans('tasks.repeat.day_of_month', ['day' => $repeat->day]),
            $repeat instanceof Yearly => $this->translator->trans('tasks.repeat.yearly', [
                'date' => $this->dates->yearly($repeat->month, $repeat->day),
            ]),
            default => '',
        };
    }

    private function every(Every $every): string
    {
        $rule = $this->translator->trans('tasks.repeat.every.' . $every->unit->value, ['count' => $every->count]);

        return (
            $every->fromCompletion ? $this->translator->trans('tasks.repeat.from_completion', ['rule' => $rule]) : $rule
        );
    }

    private function weekdays(Weekdays $weekdays): string
    {
        if (Iter\count($weekdays->weekdays) === 7) {
            return $this->translator->trans('tasks.repeat.every.days', ['count' => 1]);
        }

        $names = Vec\map($weekdays->weekdays, fn(Weekday $weekday): string => $this->dates->weekday($weekday));
        $listed = new IntlListFormatter(House::locale($this->locale->getLocale())->value)->format($names);

        return $this->translator->trans('tasks.repeat.weekdays', [
            'days' => $listed === false ? Str\join($names, glue: ', ') : $listed,
        ]);
    }
}
