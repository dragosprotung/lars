<?php

declare(strict_types=1);

namespace Lares\Tasks\Infrastructure\Projection;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Filter;
use Lares\Tasks\Projection\Filters as FiltersInterface;
use Override;
use Psl\Type;

final readonly class Filters implements FiltersInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function of(Person\Id $person): array
    {
        return Type\vec(Type\instance_of(Filter::class))
            ->coerce(
                $this->entityManager
                    ->createQuery(
                        'SELECT filter FROM '
                        . Filter::class
                        . ' filter WHERE filter.owner IS NULL OR filter.owner = :person ORDER BY filter.id',
                    )
                    ->setParameter('person', $person->asString())
                    ->getResult(),
            );
    }
}
