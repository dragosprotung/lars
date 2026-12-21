<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Projection;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\AccessToken;
use Lares\Core\Model\Person;
use Lares\Core\Projection\AccessTokens as AccessTokensInterface;
use Override;
use Psl\Type;

final readonly class AccessTokens implements AccessTokensInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function of(Person\Id $person): array
    {
        return Type\vec(Type\instance_of(AccessToken::class))
            ->coerce(
                $this->entityManager
                    ->createQuery(
                        'SELECT token FROM '
                        . AccessToken::class
                        . ' token WHERE token.person = :person ORDER BY token.id DESC',
                    )
                    ->setParameter('person', $person->asString())
                    ->getResult(),
            );
    }

    #[Override]
    public function all(): array
    {
        return Type\vec(Type\instance_of(AccessToken::class))
            ->coerce(
                $this->entityManager
                    ->createQuery('SELECT token FROM ' . AccessToken::class . ' token ORDER BY token.id DESC')
                    ->getResult(),
            );
    }
}
