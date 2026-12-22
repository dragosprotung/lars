<?php

declare(strict_types=1);

namespace Lares\Training\Command\PlanBatches;

use Lares\Core\Command\CommandHandler;
use Lares\Training\Model\Season\Batch;
use Lares\Training\Repository\Seasons;
use Psl\Iter;
use Psl\Vec;

final readonly class PlanBatchesHandler implements CommandHandler
{
    public function __construct(
        private Seasons $seasons,
    ) {}

    public function __invoke(PlanBatches $command): void
    {
        $season = $this->seasons->find($command->season);
        $gone = [...$command->removed, ...Vec\map($command->batches, static fn(Batch $batch): string => $batch->name)];

        $season?->planBatches([
            ...Vec\filter($season->batches(), static fn(Batch $batch): bool => !Iter\contains($gone, $batch->name)),
            ...$command->batches,
        ]);
    }
}
