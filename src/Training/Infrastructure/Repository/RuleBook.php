<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Person;
use Lares\Training\Model\Rules;
use Lares\Training\Repository\RuleBook as RuleBookInterface;
use Override;
use Psl\Vec;

final readonly class RuleBook implements RuleBookInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function of(Person\Id $athlete): array
    {
        return Vec\values($this->entityManager->getRepository(Rules::class)->findBy([
            'athlete' => $athlete->asString(),
        ], ['version' => 'ASC']));
    }

    #[Override]
    public function add(Rules $rules): void
    {
        $this->entityManager->persist($rules);
    }
}
