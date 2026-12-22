<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Projection;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Activity;
use Lares\Training\Model\Garmin\Wellness;
use Lares\Training\Model\Garmin\Workout;
use Lares\Training\Model\Season;
use Lares\Training\Model\Session;
use Lares\Training\Projection\GarminCopies as GarminCopiesInterface;
use Override;
use Psl\Type;

final readonly class GarminCopies implements GarminCopiesInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function lastActivity(Person\Id $athlete): ?Day
    {
        return $this->last(Activity::class, $athlete);
    }

    #[Override]
    public function lastWellness(Person\Id $athlete): ?Day
    {
        return $this->last(Wellness::class, $athlete);
    }

    #[Override]
    public function plannedWorkouts(Person\Id $athlete): array
    {
        $rows = Type\vec(Type\shape(['workout' => Type\int(), 'day' => Type\string()]))
            ->coerce(
                $this->entityManager
                    ->createQuery(
                        'SELECT session.garminWorkout AS workout, MAX(session.day) AS day FROM '
                        . Session::class
                        . ' session JOIN '
                        . Season::class
                        . ' season WITH season.id = session.season'
                        . ' WHERE season.athlete = :athlete AND session.garminWorkout IS NOT NULL'
                        . ' GROUP BY session.garminWorkout',
                    )
                    ->setParameter('athlete', $athlete->asString())
                    ->getScalarResult(),
            );
        $planned = [];

        foreach ($rows as $row) {
            $planned[$row['workout']] = Day::fromString($row['day']);
        }

        return $planned;
    }

    #[Override]
    public function workouts(Person\Id $athlete): array
    {
        return Type\vec(Type\int())
            ->coerce(
                $this->entityManager
                    ->createQuery(
                        'SELECT workout.id FROM ' . Workout::class . ' workout WHERE workout.athlete = :athlete',
                    )
                    ->setParameter('athlete', $athlete->asString())
                    ->getSingleColumnResult(),
            );
    }

    /**
     * @param class-string $model
     */
    private function last(string $model, Person\Id $athlete): ?Day
    {
        $day = Type\nullable(Type\string())
            ->coerce(
                $this->entityManager
                    ->createQuery('SELECT MAX(one.day) FROM ' . $model . ' one WHERE one.athlete = :athlete')
                    ->setParameter('athlete', $athlete->asString())
                    ->getSingleScalarResult(),
            );

        return $day === null ? null : Day::fromString($day);
    }
}
