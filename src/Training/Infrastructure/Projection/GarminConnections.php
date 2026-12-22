<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Projection;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Connection;
use Lares\Training\Projection\GarminConnections as GarminConnectionsInterface;
use Override;

final readonly class GarminConnections implements GarminConnectionsInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function of(Person\Id $person): ?Connection
    {
        return $this->entityManager->find(Connection::class, $person->asString());
    }
}
