<?php

declare(strict_types=1);

namespace Lares\Training\Command\TakeOverWellness;

use Lares\Core\Command\CommandHandler;
use Lares\Training\Repository\Garmin\WellnessDays;

final readonly class TakeOverWellnessHandler implements CommandHandler
{
    public function __construct(
        private WellnessDays $days,
    ) {}

    public function __invoke(TakeOverWellness $command): void
    {
        foreach ($command->days as $day) {
            $kept = $this->days->find($day->athlete(), $day->day());
            $kept?->takeOver($day->readings(), $day->readAt());

            if ($kept === null) {
                $this->days->add($day);
            }
        }
    }
}
