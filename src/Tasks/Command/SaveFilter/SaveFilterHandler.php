<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\SaveFilter;

use Lares\Core\Clock;
use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Model\Filter;
use Lares\Tasks\Repository\Filters;

final readonly class SaveFilterHandler implements CommandHandler
{
    public function __construct(
        private Filters $filters,
        private Clock $clock,
    ) {}

    public function __invoke(SaveFilter $command): void
    {
        $this->filters->add(
            new Filter($command->filter, $command->name, $command->conditions, $command->owner, $this->clock->now()),
        );
    }
}
