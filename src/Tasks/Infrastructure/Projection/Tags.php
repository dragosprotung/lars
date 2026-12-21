<?php

declare(strict_types=1);

namespace Lares\Tasks\Infrastructure\Projection;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Projection\Tags as TagsInterface;
use Override;
use Psl\Type;

final readonly class Tags implements TagsInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function all(): array
    {
        return Type\vec(Type\instance_of(Tag::class))
            ->coerce(
                $this->entityManager
                    ->createQuery('SELECT tag FROM ' . Tag::class . ' tag ORDER BY tag.name')
                    ->getResult(),
            );
    }
}
