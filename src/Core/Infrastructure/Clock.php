<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure;

use Lares\Core\Clock as ClockInterface;
use Override;
use Psl\DateTime\Timestamp;
use Psr\Clock\ClockInterface as PsrClock;

final readonly class Clock implements ClockInterface
{
    public function __construct(
        private PsrClock $clock,
    ) {}

    #[Override]
    public function now(): Timestamp
    {
        return Timestamp::fromStdlib($this->clock->now());
    }
}
