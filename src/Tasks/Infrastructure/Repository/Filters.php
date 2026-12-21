<?php

declare(strict_types=1);

namespace Lares\Tasks\Infrastructure\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Tasks\Model\Filter;
use Lares\Tasks\Repository\Filters as FiltersInterface;
use Override;

final readonly class Filters implements FiltersInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function find(Filter\Id $id): ?Filter
    {
        return $this->entityManager->find(Filter::class, $id->asString());
    }

    #[Override]
    public function add(Filter $filter): void
    {
        $this->entityManager->persist($filter);
    }

    #[Override]
    public function remove(Filter $filter): void
    {
        $this->entityManager->remove($filter);
    }
}
