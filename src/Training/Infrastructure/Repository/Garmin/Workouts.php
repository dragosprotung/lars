<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Repository\Garmin;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Training\Model\Garmin\Workout;
use Lares\Training\Repository\Garmin\Workouts as WorkoutsInterface;
use Override;

final readonly class Workouts implements WorkoutsInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function find(int $id): ?Workout
    {
        return $this->entityManager->find(Workout::class, $id);
    }

    #[Override]
    public function add(Workout $workout): void
    {
        $this->entityManager->persist($workout);
    }

    #[Override]
    public function remove(Workout $workout): void
    {
        $this->entityManager->remove($workout);
    }
}
