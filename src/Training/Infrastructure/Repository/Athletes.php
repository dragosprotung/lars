<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Person;
use Lares\Training\Model\Athlete;
use Lares\Training\Repository\Athletes as AthletesInterface;
use Override;

final readonly class Athletes implements AthletesInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function find(Person\Id $person): ?Athlete
    {
        return $this->entityManager->find(Athlete::class, $person->asString());
    }

    #[Override]
    public function add(Athlete $athlete): void
    {
        $this->entityManager->persist($athlete);
    }
}
