<?php

declare(strict_types=1);

namespace Lares\Training\Garmin;

// Garmin has sent the person a code, and the login waits for it.
final readonly class CodeAsked
{
    /**
     * @param non-empty-string $attempt What the container knows the waiting login by.
     */
    public function __construct(
        public string $attempt,
    ) {}
}
