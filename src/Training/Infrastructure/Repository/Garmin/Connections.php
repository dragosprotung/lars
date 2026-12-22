<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Repository\Garmin;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Connection;
use Lares\Training\Repository\Garmin\Connections as ConnectionsInterface;
use Override;

final readonly class Connections implements ConnectionsInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function find(Person\Id $person): ?Connection
    {
        return $this->entityManager->find(Connection::class, $person->asString());
    }

    #[Override]
    public function add(Connection $connection): void
    {
        $this->entityManager->persist($connection);
    }

    #[Override]
    public function remove(Connection $connection): void
    {
        $this->entityManager->remove($connection);
    }
}
