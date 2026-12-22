<?php

declare(strict_types=1);

namespace Lares\Training\Garmin;

// A person's login at Garmin, as the container hands it out: it opens their account, so it is kept only sealed.
final readonly class Login
{
    /**
     * @param non-empty-string $text
     */
    public function __construct(
        #[\SensitiveParameter]
        public string $text,
    ) {}
}
