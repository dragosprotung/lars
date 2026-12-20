<?php

declare(strict_types=1);

namespace Lares\Tasks\Model\Task;

enum Priority: string
{
    case None = 'none';
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
}
