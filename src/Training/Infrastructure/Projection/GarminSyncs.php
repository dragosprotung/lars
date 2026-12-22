<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Projection;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Person;
use Lares\Training\Model\Athlete;
use Lares\Training\Model\Garmin\Connection;
use Lares\Training\Model\Garmin\Sync;
use Lares\Training\Projection\GarminSyncs as GarminSyncsInterface;
use Override;
use Psl\Dict;
use Psl\Type;
use Psl\Vec;

final readonly class GarminSyncs implements GarminSyncsInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function of(Person\Id $athlete): array
    {
        return Dict\reindex(
            $this->entityManager->getRepository(Sync::class)->findBy(['athlete' => $athlete->asString()]),
            static fn(Sync $sync): string => $sync->part()->value,
        );
    }

    #[Override]
    public function athletes(): array
    {
        return Vec\map(
            Type\vec(Type\string())
                ->coerce(
                    $this->entityManager
                        ->createQuery(
                            'SELECT athlete.person FROM '
                            . Athlete::class
                            . ' athlete JOIN '
                            . Connection::class
                            . ' connection WITH connection.person = athlete.person WHERE connection.endedAt IS NULL',
                        )
                        ->getSingleColumnResult(),
                ),
            Person\Id::fromString(...),
        );
    }
}
