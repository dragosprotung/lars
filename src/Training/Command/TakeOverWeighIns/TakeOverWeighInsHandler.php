<?php

declare(strict_types=1);

namespace Lares\Training\Command\TakeOverWeighIns;

use Lares\Core\Command\CommandHandler;
use Lares\Training\Repository\Garmin\WeighIns;

final readonly class TakeOverWeighInsHandler implements CommandHandler
{
    public function __construct(
        private WeighIns $weighIns,
    ) {}

    public function __invoke(TakeOverWeighIns $command): void
    {
        foreach ($command->weighIns as $weighIn) {
            $kept = $this->weighIns->find($weighIn->athlete(), $weighIn->day());
            $kept?->takeOver($weighIn->kg(), $weighIn->bodyFat(), $weighIn->source());

            if ($kept === null) {
                $this->weighIns->add($weighIn);
            }
        }
    }
}
