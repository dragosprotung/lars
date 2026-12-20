<?php

declare(strict_types=1);

namespace Lares\Tasks\Repository;

use Lares\Tasks\Model\Task;
use RuntimeException;

// A task that is asked for by its id and is not there: deleted since the screen was drawn, most likely.
final class NoSuchTask extends RuntimeException
{
    public static function withId(Task\Id $id): self
    {
        return new self('There is no task ' . $id->asString() . '.');
    }
}
