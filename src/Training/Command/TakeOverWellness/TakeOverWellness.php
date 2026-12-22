<?php

declare(strict_types=1);

namespace Lares\Training\Command\TakeOverWellness;

use Lares\Core\Command\Command;
use Lares\Training\Model\Garmin\Wellness;

// Garmin has said how an athlete was on some days.
final readonly class TakeOverWellness implements Command
{
    /**
     * @param list<Wellness> $days
     */
    public function __construct(
        public array $days,
    ) {}
}
