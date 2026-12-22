<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Projection;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Person;
use Lares\Training\Model\Rules;
use Lares\Training\Projection\RuleBook as RuleBookInterface;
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
}
