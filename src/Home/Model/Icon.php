<?php

declare(strict_types=1);

namespace Lares\Home\Model;

// An icon is kept under the hash of its content, so its address never changes and a browser may keep it for good.
final readonly class Icon
{
    /**
     * @param non-empty-string $hash
     * @param non-empty-string $type Its media type, e.g. image/svg+xml.
     */
    public function __construct(
        public string $hash,
        public string $type,
        public string $content,
    ) {}
}
