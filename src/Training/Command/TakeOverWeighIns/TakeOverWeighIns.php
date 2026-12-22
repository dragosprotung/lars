<?php

declare(strict_types=1);

namespace Lares\Training\Command\TakeOverWeighIns;

use Lares\Core\Command\Command;
use Lares\Training\Model\Garmin\WeighIn;

// Garmin has said what an athlete weighed on some days.
final readonly class TakeOverWeighIns implements Command
{
    /**
     * @param list<WeighIn> $weighIns
     */
    public function __construct(
        public array $weighIns,
    ) {}
}
