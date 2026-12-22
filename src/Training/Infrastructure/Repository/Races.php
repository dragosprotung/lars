<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Training\Model\Race;
use Lares\Training\Repository\Races as RacesInterface;
use Override;

final readonly class Races implements RacesInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function find(Race\Id $id): ?Race
    {
        return $this->entityManager->find(Race::class, $id->asString());
    }

    #[Override]
    public function add(Race $race): void
    {
        $this->entityManager->persist($race);
    }

    #[Override]
    public function remove(Race $race): void
    {
        $this->entityManager->remove($race);
    }
}
