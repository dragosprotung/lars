<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Training\Model\Season;
use Lares\Training\Repository\Seasons as SeasonsInterface;
use Override;

final readonly class Seasons implements SeasonsInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function find(Season\Id $id): ?Season
    {
        return $this->entityManager->find(Season::class, $id->asString());
    }

    #[Override]
    public function add(Season $season): void
    {
        $this->entityManager->persist($season);
    }
}
