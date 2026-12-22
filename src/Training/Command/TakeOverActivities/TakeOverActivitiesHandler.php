<?php

declare(strict_types=1);

namespace Lares\Training\Command\TakeOverActivities;

use Lares\Core\Command\CommandHandler;
use Lares\Training\Model\Garmin\Activity;
use Lares\Training\Repository\Garmin\Activities;
use Psl\Iter;
use Psl\Vec;

final readonly class TakeOverActivitiesHandler implements CommandHandler
{
    public function __construct(
        private Activities $activities,
    ) {}

    public function __invoke(TakeOverActivities $command): void
    {
        $there = Vec\map($command->activities, static fn(Activity $activity): int => $activity->id());

        foreach ($this->activities->between($command->athlete, $command->from, $command->until) as $kept) {
            if (Iter\contains($there, $kept->id())) {
                continue;
            }

            $this->activities->remove($kept);
        }

        foreach ($command->activities as $activity) {
            $kept = $this->activities->find($activity->id());
            $kept?->takeOver($activity->day(), $activity->start(), $activity->kind(), $activity->effort());

            if ($kept === null) {
                $this->activities->add($activity);
            }
        }
    }
}
