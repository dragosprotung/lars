<?php

declare(strict_types=1);

namespace Lares\Training\Projection;

use Lares\Core\Model\Person;

interface Athletes
{
    public function has(Person\Id $person): bool;
}
