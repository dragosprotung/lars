<?php

declare(strict_types=1);

namespace Lares\Tasks\Components\Overview;

// One small fact under a row's title: a sign and a few words.
final readonly class Mark
{
    /**
     * @param string $kind What it is about, for the look: `late`, `progress`, `urgent`.
     * @param string $icon Empty for none.
     */
    public function __construct(
        public string $kind,
        public string $icon,
        public string $text,
    ) {}
}
