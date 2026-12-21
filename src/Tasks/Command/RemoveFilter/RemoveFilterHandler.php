<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\RemoveFilter;

use Lares\Core\Command\CommandHandler;
use Lares\Tasks\Repository\Filters;

final readonly class RemoveFilterHandler implements CommandHandler
{
    public function __construct(
        private Filters $filters,
    ) {}

    // A filter that someone else keeps to themselves is out of reach, and one that is gone already is left gone.
    public function __invoke(RemoveFilter $command): void
    {
        $filter = $this->filters->find($command->filter);

        if ($filter !== null && $filter->isFor($command->by)) {
            $this->filters->remove($filter);
        }
    }
}
