<?php

declare(strict_types=1);

namespace Lares\Training\Model\Season;

// A part of the season with one aim: Base 1, Peak.
final readonly class Phase
{
    /**
     * @param non-empty-string $name
     */
    public function __construct(
        public string $name,
        public Span $span,
        public string $focus = '',
        public Split $split = new Split(),
    ) {}
}
