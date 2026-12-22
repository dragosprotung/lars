<?php

declare(strict_types=1);

namespace Lares\Training\Garmin;

use RuntimeException;
use Throwable;

final class Trouble extends RuntimeException
{
    public function __construct(
        public readonly Reason $reason,
        ?Throwable $previous = null,
    ) {
        parent::__construct('Garmin: ' . $reason->value . '.', previous: $previous);
    }
}
