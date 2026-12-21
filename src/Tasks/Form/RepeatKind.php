<?php

declare(strict_types=1);

namespace Lares\Tasks\Form;

// The ways a task can come back, as the editor offers them.
enum RepeatKind: string
{
    case None = 'none';
    case Every = 'every';
    case Weekdays = 'weekdays';
    case NthWeekday = 'nth';
    case DayOfMonth = 'day';
    case Yearly = 'yearly';
}
