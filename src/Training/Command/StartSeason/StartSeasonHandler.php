<?php

declare(strict_types=1);

namespace Lares\Training\Command\StartSeason;

use Lares\Core\Command\CommandHandler;
use Lares\Training\Model\Athlete;
use Lares\Training\Model\Season;
use Lares\Training\Repository\Athletes;
use Lares\Training\Repository\Seasons;

final readonly class StartSeasonHandler implements CommandHandler
{
    public function __construct(
        private Athletes $athletes,
        private Seasons $seasons,
    ) {}

    public function __invoke(StartSeason $command): void
    {
        if ($this->athletes->find($command->athlete) === null) {
            $this->athletes->add(new Athlete($command->athlete));
        }

        $season = new Season($command->id, $command->athlete, $command->name);
        $season->last($command->start, $command->end);
        $this->seasons->add($season);
    }
}
