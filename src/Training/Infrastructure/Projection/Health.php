<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Projection;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\WeighIn;
use Lares\Training\Model\Garmin\Wellness;
use Lares\Training\Projection\Health as HealthInterface;
use Override;
use Psl\Type;
use Psl\Vec;

final readonly class Health implements HealthInterface
{
    private const int DAYS_OF_WELLNESS = 14;
    private const int DAYS_OF_WEIGHT = 90;

    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function days(Person\Id $athlete, Day $until): array
    {
        return Vec\reverse(
            Type\vec(Type\instance_of(Wellness::class))
                ->coerce(
                    $this->entityManager
                        ->createQuery(
                            'SELECT one FROM '
                            . Wellness::class
                            . ' one WHERE one.athlete = :athlete AND one.day <= :until ORDER BY one.day DESC',
                        )
                        ->setParameter('athlete', $athlete->asString())
                        ->setParameter('until', $until->asString())
                        ->setMaxResults(self::DAYS_OF_WELLNESS)
                        ->getResult(),
                ),
        );
    }

    #[Override]
    public function daysBetween(Person\Id $athlete, Day $from, Day $until): array
    {
        return Type\vec(Type\instance_of(Wellness::class))
            ->coerce(
                $this->entityManager
                    ->createQuery(
                        'SELECT one FROM '
                        . Wellness::class
                        . ' one WHERE one.athlete = :athlete AND one.day BETWEEN :from AND :until ORDER BY one.day',
                    )
                    ->setParameter('athlete', $athlete->asString())
                    ->setParameter('from', $from->asString())
                    ->setParameter('until', $until->asString())
                    ->getResult(),
            );
    }

    #[Override]
    public function weighInsBetween(Person\Id $athlete, Day $from, Day $until): array
    {
        return Type\vec(Type\instance_of(WeighIn::class))
            ->coerce(
                $this->entityManager
                    ->createQuery(
                        'SELECT one FROM '
                        . WeighIn::class
                        . ' one WHERE one.athlete = :athlete AND one.day BETWEEN :from AND :until ORDER BY one.day',
                    )
                    ->setParameter('athlete', $athlete->asString())
                    ->setParameter('from', $from->asString())
                    ->setParameter('until', $until->asString())
                    ->getResult(),
            );
    }

    #[Override]
    public function weighIns(Person\Id $athlete, Day $until): array
    {
        return $this->weighInsBetween($athlete, $until->plusDays(-self::DAYS_OF_WEIGHT), $until);
    }
}
