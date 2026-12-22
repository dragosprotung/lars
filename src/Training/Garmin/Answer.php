<?php

declare(strict_types=1);

namespace Lares\Training\Garmin;

// What one of the Garmin server's tools answered.
final readonly class Answer
{
    /**
     * @param string $text JSON when there is something, and a sentence when there is nothing or it went wrong.
     * @param null|Login $renewed The login that holds from now on. Null when it is still the one that was sent.
     */
    public function __construct(
        public string $text,
        public ?Login $renewed = null,
    ) {}
}
