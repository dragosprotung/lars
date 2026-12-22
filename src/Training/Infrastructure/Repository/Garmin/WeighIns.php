<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Repository\Garmin;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\WeighIn;
use Lares\Training\Repository\Garmin\WeighIns as WeighInsInterface;
use Override;

final readonly class WeighIns implements WeighInsInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function find(Person\Id $athlete, Day $day): ?WeighIn
    {
        return $this->entityManager->find(WeighIn::class, [
            'athlete' => $athlete->asString(),
            'day' => $day->asString(),
        ]);
    }

    #[Override]
    public function add(WeighIn $weighIn): void
    {
        $this->entityManager->persist($weighIn);
    }
}
