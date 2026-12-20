<?php

declare(strict_types=1);

namespace Lares\Core\Repository;

use Lares\Core\Model\Person;

interface People
{
    public function find(Person\Id $id): ?Person;
}
