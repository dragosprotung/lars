<?php

declare(strict_types=1);

namespace Lares\Core\Projection;

use Lares\Core\Model\Person;

interface People
{
    /**
     * The person who signs in under that name at the provider, whatever its case.
     */
    public function withAccount(string $account): ?Person;

    public function find(Person\Id $id): ?Person;

    /**
     * @return list<Person> Everyone of the house, by name; those who can sign in come first.
     */
    public function all(): array;
}
