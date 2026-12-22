<?php

declare(strict_types=1);

namespace Lares\Training\Command\MeasureThreshold;

use Lares\Core\Command\CommandHandler;
use Lares\Training\Repository\Athletes;

final readonly class MeasureThresholdHandler implements CommandHandler
{
    public function __construct(
        private Athletes $athletes,
    ) {}

    public function __invoke(MeasureThreshold $command): void
    {
        $this->athletes->find($command->athlete)?->measure($command->threshold);
    }
}
