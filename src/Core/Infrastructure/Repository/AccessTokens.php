<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\AccessToken;
use Lares\Core\Repository\AccessTokens as AccessTokensInterface;
use Override;

final readonly class AccessTokens implements AccessTokensInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function find(AccessToken\Id $id): ?AccessToken
    {
        return $this->entityManager->find(AccessToken::class, $id->asString());
    }

    #[Override]
    public function withSecret(#[\SensitiveParameter] AccessToken\Secret $secret): ?AccessToken
    {
        return $this->entityManager->getRepository(AccessToken::class)->findOneBy(['secretHash' => $secret->hash()]);
    }

    #[Override]
    public function add(#[\SensitiveParameter] AccessToken $token): void
    {
        $this->entityManager->persist($token);
    }

    #[Override]
    public function remove(#[\SensitiveParameter] AccessToken $token): void
    {
        $this->entityManager->remove($token);
    }
}
