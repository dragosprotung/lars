<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Projection;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Person;
use Lares\Core\Projection\People as PeopleInterface;
use Override;
use Psl\Type;

final readonly class People implements PeopleInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function withAccount(string $account): ?Person
    {
        if ($account === '') {
            return null;
        }

        return Type\nullable(Type\instance_of(Person::class))
            ->coerce(
                $this->entityManager
                    ->createQuery('SELECT person FROM ' . Person::class . ' person WHERE person.account = :account')
                    ->setParameter('account', Person::normalized($account))
                    ->getOneOrNullResult(),
            );
    }

    #[Override]
    public function find(Person\Id $id): ?Person
    {
        return $this->entityManager->find(Person::class, $id->asString());
    }
}
