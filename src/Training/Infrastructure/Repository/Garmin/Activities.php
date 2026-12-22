<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Repository\Garmin;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Activity;
use Lares\Training\Repository\Garmin\Activities as ActivitiesInterface;
use Override;
use Psl\Type;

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
    public function between(Person\Id $athlete, Day $from, Day $until): array
    {
        return Type\vec(Type\instance_of(Activity::class))
            ->coerce(
                $this->entityManager
                    ->createQuery(
                        'SELECT activity FROM '
                        . Activity::class
                        . ' activity WHERE activity.athlete = :athlete AND activity.day BETWEEN :from AND :until',
                    )
                    ->setParameter('athlete', $athlete->asString())
                    ->setParameter('from', $from->asString())
                    ->setParameter('until', $until->asString())
                    ->getResult(),
            );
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
