<?php

declare(strict_types=1);

namespace Lares\Core\Navigation;

final readonly class Entry
{
    /**
     * @param non-empty-string $route The route the entry opens. Every route of its module starts with this name, which is how the frame knows where you are.
     * @param non-empty-string $label A translation key.
     * @param non-empty-string $icon
     * @param int $position Lower comes first.
     * @param bool $open Whether it is listed for someone who is not signed in, as its screen then has to be open too.
     */
    public function __construct(
        public string $route,
        public string $label,
        public string $icon,
        public int $position,
        public bool $open = false,
    ) {}
}
