<?php

declare(strict_types=1);

namespace Lares\Home\Infrastructure\Projection;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Home\Model\Tile;
use Lares\Home\Model\Tile\Section;
use Lares\Home\Projection\Tiles as TilesInterface;
use Override;
use Psl\Type;

final readonly class Tiles implements TilesInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function in(Section $section): array
    {
        return Type\vec(Type\instance_of(Tile::class))
            ->coerce(
                $this->entityManager
                    ->createQuery(
                        'SELECT tile FROM '
                        . Tile::class
                        . ' tile WHERE tile.section = :section ORDER BY tile.position',
                    )
                    ->setParameter('section', $section)
                    ->getResult(),
            );
    }
}
