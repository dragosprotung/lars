<?php

declare(strict_types=1);

namespace Lares\Tasks\Infrastructure\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Repository\Tags as TagsInterface;
use Override;

final readonly class Tags implements TagsInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function find(Tag\Id $id): ?Tag
    {
        return $this->entityManager->find(Tag::class, $id->asString());
    }

    #[Override]
    public function add(Tag $tag): void
    {
        $this->entityManager->persist($tag);
    }

    #[Override]
    public function remove(Tag $tag): void
    {
        $this->entityManager->remove($tag);
    }
}
