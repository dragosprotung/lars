<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Projection;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Person;
use Lares\Training\Model\Athlete;
use Lares\Training\Projection\Athletes as AthletesInterface;
use Override;

final readonly class Athletes implements AthletesInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function has(Person\Id $person): bool
    {
        return $this->entityManager->getRepository(Athlete::class)->count(['person' => $person->asString()]) > 0;
    }
}
