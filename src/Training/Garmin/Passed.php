<?php

declare(strict_types=1);

namespace Lares\Training\Garmin;

// What a person's Garmin server answered a program, to be handed on as it is.
final readonly class Passed
{
    /**
     * @param string $type The body's content type. Empty when there is no body.
     * @param null|Login $renewed The login that holds from now on. Null when it is still the one that was sent.
     */
    public function __construct(
        public int $status,
        public string $type,
        public string $body,
        public ?Login $renewed = null,
    ) {}
}
