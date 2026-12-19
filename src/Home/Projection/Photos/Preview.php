<?php

declare(strict_types=1);

namespace Lares\Home\Projection\Photos;

// A photo's picture at screen size, as it is sent to a browser.
final readonly class Preview
{
    public function __construct(
        public string $type,
        public string $content,
    ) {}
}
