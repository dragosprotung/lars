<?php

declare(strict_types=1);

namespace Lares\Home\Infrastructure\Projection;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Home\Model\Icon;
use Lares\Home\Projection\Icons as IconsInterface;
use Override;

final readonly class Icons implements IconsInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function find(string $hash): ?Icon
    {
        return $this->entityManager->find(Icon::class, $hash);
    }
}
