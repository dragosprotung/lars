<?php

declare(strict_types=1);

namespace Lares\Core;

use Psl\DateTime\Timestamp;

/**
 * What time it is. Whoever needs the time asks here and never the system, so a test can set it.
 * A model does not ask at all: it is told the time by whoever calls it.
 */
interface Clock
{
    public function now(): Timestamp;
}
