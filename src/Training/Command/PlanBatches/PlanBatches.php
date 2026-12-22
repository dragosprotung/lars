<?php

declare(strict_types=1);

namespace Lares\Training\Command\PlanBatches;

use Lares\Core\Command\Command;
use Lares\Training\Model\Season;
use Lares\Training\Model\Season\Batch;

// Some batches of a season are planned anew, known by their names. The others stay as they are.
final readonly class PlanBatches implements Command
{
    /**
     * @param list<Batch> $batches
     * @param list<string> $removed The names of those that are to go.
     */
    public function __construct(
        public Season\Id $season,
        public array $batches,
        public array $removed = [],
    ) {}
}
