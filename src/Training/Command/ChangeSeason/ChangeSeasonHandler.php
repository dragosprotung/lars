<?php

declare(strict_types=1);

namespace Lares\Training\Command\ChangeSeason;

use Lares\Core\Command\CommandHandler;
use Lares\Training\Repository\Seasons;

final readonly class ChangeSeasonHandler implements CommandHandler
{
    public function __construct(
        private Seasons $seasons,
    ) {}

    public function __invoke(ChangeSeason $command): void
    {
        $season = $this->seasons->find($command->season);
        $season?->last($command->start, $command->end);
        $season?->aimFor($command->goals);
        $season?->fitInto($command->constraints);
        $season?->planPhases($command->phases);
    }
}
