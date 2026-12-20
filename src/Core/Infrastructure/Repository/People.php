<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Person;
use Lares\Core\Repository\People as PeopleInterface;
use Override;

final readonly class People implements PeopleInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function find(Person\Id $id): ?Person
    {
        return $this->entityManager->find(Person::class, $id->asString());
    }
}
