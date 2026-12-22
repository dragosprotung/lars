<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Training\Model\Session;
use Lares\Training\Repository\Sessions as SessionsInterface;
use Override;

final readonly class Sessions implements SessionsInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function find(Session\Id $id): ?Session
    {
        return $this->entityManager->find(Session::class, $id->asString());
    }

    #[Override]
    public function add(Session $session): void
    {
        $this->entityManager->persist($session);
    }

    #[Override]
    public function remove(Session $session): void
    {
        $this->entityManager->remove($session);
    }
}
