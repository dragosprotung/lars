<?php

declare(strict_types=1);

namespace Lares\Training\Command\MeasureThreshold;

use Lares\Core\Command\Command;
use Lares\Core\Model\Person;
use Lares\Training\Model\Athlete\Threshold;

// Something of an athlete was measured, or estimated anew.
final readonly class MeasureThreshold implements Command
{
    public function __construct(
        public Person\Id $athlete,
        public Threshold $threshold,
    ) {}
}
