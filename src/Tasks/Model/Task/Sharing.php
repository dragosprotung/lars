<?php

declare(strict_types=1);

namespace Lares\Tasks\Model\Task;

// How several people have one task: it is done when any one of them did it, or only when each of them has.
enum Sharing: string
{
    case Any = 'any';
    case All = 'all';
}
