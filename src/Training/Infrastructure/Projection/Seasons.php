<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Projection;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Person;
use Lares\Training\Model\Season;
use Lares\Training\Projection\Seasons as SeasonsInterface;
use Override;
use Psl\Vec;

final readonly class Seasons implements SeasonsInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function of(Person\Id $athlete): array
    {
        return Vec\values($this->entityManager->getRepository(Season::class)->findBy([
            'athlete' => $athlete->asString(),
        ], ['name' => 'ASC']));
    }
}
