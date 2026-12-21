<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\RemoveFilter;

use Lares\Core\Command\Command;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Filter;

// Someone removed a saved filter: one of the household's, or one of their own.
final readonly class RemoveFilter implements Command
{
    public function __construct(
        public Filter\Id $filter,
        public Person\Id $by,
    ) {}
}
