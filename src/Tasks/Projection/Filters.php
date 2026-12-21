<?php

declare(strict_types=1);

namespace Lares\Tasks\Projection;

use Lares\Core\Model\Person;
use Lares\Tasks\Model\Filter;

interface Filters
{
    /**
     * @return list<Filter> The household's filters and that person's own, in the order they were saved.
     */
    public function of(Person\Id $person): array;
}
