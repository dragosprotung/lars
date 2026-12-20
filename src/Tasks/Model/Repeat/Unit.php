<?php

declare(strict_types=1);

namespace Lares\Tasks\Model\Repeat;

enum Unit: string
{
    case Days = 'days';
    case Weeks = 'weeks';
    case Months = 'months';
    case Years = 'years';
}
