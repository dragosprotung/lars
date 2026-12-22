<?php

declare(strict_types=1);

namespace Lares\Training\Command\TakeOverWorkouts;

use Lares\Core\Command\CommandHandler;
use Lares\Training\Repository\Garmin\Workouts;

final readonly class TakeOverWorkoutsHandler implements CommandHandler
{
    public function __construct(
        private Workouts $workouts,
    ) {}

    public function __invoke(TakeOverWorkouts $command): void
    {
        foreach ($command->workouts as $workout) {
            $kept = $this->workouts->find($workout->id());
            $kept?->takeOver($workout->content());

            if ($kept === null) {
                $this->workouts->add($workout);
            }
        }

        foreach ($command->gone as $id) {
            $this->workouts->find($id)?->miss($command->today);
        }
    }
}
