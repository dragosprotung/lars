<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Repository\Garmin;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Part;
use Lares\Training\Model\Garmin\Sync;
use Lares\Training\Repository\Garmin\Syncs as SyncsInterface;
use Override;

final readonly class Syncs implements SyncsInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function find(Person\Id $athlete, Part $part): ?Sync
    {
        return $this->entityManager->find(Sync::class, ['athlete' => $athlete->asString(), 'part' => $part->value]);
    }

    #[Override]
    public function add(Sync $sync): void
    {
        $this->entityManager->persist($sync);
    }
}
