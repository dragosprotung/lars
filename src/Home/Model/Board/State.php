<?php

declare(strict_types=1);

namespace Lares\Home\Model\Board;

enum State: string
{
    case Up = 'up';
    case Down = 'down';
    case Unknown = 'unknown';
}
