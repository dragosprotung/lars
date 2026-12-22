<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Repository\Garmin;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Wellness;
use Lares\Training\Repository\Garmin\WellnessDays as WellnessDaysInterface;
use Override;

final readonly class WellnessDays implements WellnessDaysInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function find(Person\Id $athlete, Day $day): ?Wellness
    {
        return $this->entityManager->find(Wellness::class, [
            'athlete' => $athlete->asString(),
            'day' => $day->asString(),
        ]);
    }

    #[Override]
    public function add(Wellness $wellness): void
    {
        $this->entityManager->persist($wellness);
    }
}
