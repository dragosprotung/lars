<?php

declare(strict_types=1);

namespace Lares\Training\Command\SaveRace;

use Lares\Core\Command\CommandHandler;
use Lares\Training\Model\Race;
use Lares\Training\Repository\Races;

final readonly class SaveRaceHandler implements CommandHandler
{
    public function __construct(
        private Races $races,
    ) {}

    public function __invoke(SaveRace $command): void
    {
        $race = $this->races->find($command->id);
        $race?->change($command->event, $command->aim);

        if ($race === null) {
            $race = new Race($command->id, $command->season, $command->event, $command->aim);
            $this->races->add($race);
        }

        $race->runOver($command->course);
        $race->notSignedUp($command->signUpFrom);
        if ($command->signedUp) {
            $race->signUp();
        }

        $race->isGarminEvent($command->garminEvent);
        $race->finishWith($command->result);
        $race->describe($command->notes);
    }
}
