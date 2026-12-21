<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\SaveFilter;

use Lares\Core\Command\Command;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Filter;
use Lares\Tasks\Model\Filter\Conditions;

// Someone gave the way they look at the overview a name, to come back to it.
final readonly class SaveFilter implements Command
{
    /**
     * @param non-empty-string $name
     * @param null|Person\Id $owner The one who keeps it to themselves. Null: it is the household's.
     */
    public function __construct(
        public Filter\Id $filter,
        public string $name,
        public Conditions $conditions,
        public ?Person\Id $owner,
    ) {}
}
