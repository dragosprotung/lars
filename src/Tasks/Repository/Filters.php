<?php

declare(strict_types=1);

namespace Lares\Tasks\Repository;

use Lares\Tasks\Model\Filter;

interface Filters
{
    public function find(Filter\Id $id): ?Filter;

    public function add(Filter $filter): void;

    public function remove(Filter $filter): void;
}
