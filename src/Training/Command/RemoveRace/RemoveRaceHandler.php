<?php

declare(strict_types=1);

namespace Lares\Training\Command\RemoveRace;

use Lares\Core\Command\CommandHandler;
use Lares\Training\Model\Season\Goal;
use Lares\Training\Repository\Races;
use Lares\Training\Repository\Seasons;
use Psl\Vec;

final readonly class RemoveRaceHandler implements CommandHandler
{
    public function __construct(
        private Races $races,
        private Seasons $seasons,
    ) {}

    public function __invoke(RemoveRace $command): void
    {
        $race = $this->races->find($command->race);
        if ($race === null) {
            return;
        }

        $season = $this->seasons->find($race->season());
        $season?->aimFor(Vec\map($season->goals(), static fn(Goal $goal): Goal => $goal->race?->equals($race->id())
            === true
                ? new Goal($goal->goal, $goal->metric)
                : $goal));
        $this->races->remove($race);
    }
}
