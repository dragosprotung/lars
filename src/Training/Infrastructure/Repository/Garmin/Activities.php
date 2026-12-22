<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Repository\Garmin;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Training\Model\Garmin\Activity;
use Lares\Training\Repository\Garmin\Activities as ActivitiesInterface;
use Override;

final readonly class Activities implements ActivitiesInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function find(int $id): ?Activity
    {
        return $this->entityManager->find(Activity::class, $id);
    }

    #[Override]
    public function add(Activity $activity): void
    {
        $this->entityManager->persist($activity);
    }

    #[Override]
    public function remove(Activity $activity): void
    {
        $this->entityManager->remove($activity);
    }
}
