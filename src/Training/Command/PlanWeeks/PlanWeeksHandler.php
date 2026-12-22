<?php

declare(strict_types=1);

namespace Lares\Training\Command\PlanWeeks;

use Lares\Core\Command\CommandHandler;
use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Season\Week;
use Lares\Training\Repository\Seasons;
use Psl\Iter;
use Psl\Vec;

final readonly class PlanWeeksHandler implements CommandHandler
{
    public function __construct(
        private Seasons $seasons,
    ) {}

    public function __invoke(PlanWeeks $command): void
    {
        $season = $this->seasons->find($command->season);
        $gone = [...$command->removed, ...Vec\map($command->weeks, static fn(Week $week): Day => $week->start)];

        $season?->planWeeks([
            ...Vec\filter($season->weeks(), static fn(Week $week): bool => !Iter\any($gone, $week->start->equals(...))),
            ...$command->weeks,
        ]);
    }
}
