<?php

declare(strict_types=1);

namespace Lares\Training\Repository;

use Lares\Core\Model\Person;
use Lares\Training\Model\Athlete;

interface Athletes
{
    public function find(Person\Id $person): ?Athlete;

    public function add(Athlete $athlete): void;
}
