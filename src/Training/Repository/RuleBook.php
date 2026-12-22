<?php

declare(strict_types=1);

namespace Lares\Training\Repository;

use Lares\Core\Model\Person;
use Lares\Training\Model\Rules;

interface RuleBook
{
    /**
     * @return list<Rules> Every version of an athlete's rules, oldest first.
     */
    public function of(Person\Id $athlete): array;

    public function add(Rules $rules): void;
}
