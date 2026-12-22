<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Projection;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Workout;
use Lares\Training\Projection\Workouts as WorkoutsInterface;
use Override;

final readonly class Workouts implements WorkoutsInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function find(int $id, Person\Id $athlete): ?Workout
    {
        return $this->entityManager
            ->getRepository(Workout::class)
            ->findOneBy([
                'id' => $id,
                'athlete' => $athlete->asString(),
            ]);
    }
}
