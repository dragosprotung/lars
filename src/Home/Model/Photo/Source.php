<?php

declare(strict_types=1);

namespace Lares\Home\Model\Photo;

enum Source: string
{
    case OnThisDay = 'on_this_day';
    case Search = 'search';
}
