<?php

declare(strict_types=1);

namespace Lares\Tasks\Model\Repeat;

// Which of a month's Saturdays. There is no fifth: where a month has one, "last" is what is meant.
enum Nth: string
{
    case First = 'first';
    case Second = 'second';
    case Third = 'third';
    case Fourth = 'fourth';
    case Last = 'last';
}
