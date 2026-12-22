<?php

declare(strict_types=1);

namespace Lares\Training\Model\Session;

// A workout in Zwift that a session is done by.
final readonly class ZwiftWorkout
{
    /**
     * @param non-empty-string $name As Zwift shows it.
     * @param string $url The page that describes it. Empty for the athlete's own.
     */
    public function __construct(
        public string $name,
        public string $url = '',
    ) {}
}
