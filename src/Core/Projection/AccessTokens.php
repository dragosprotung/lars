<?php

declare(strict_types=1);

namespace Lares\Core\Projection;

use Lares\Core\Model\AccessToken;
use Lares\Core\Model\Person;

interface AccessTokens
{
    /**
     * @return list<AccessToken> A person's tokens, the newest first.
     */
    public function of(Person\Id $person): array;

    /**
     * @return list<AccessToken> Everyone's, the newest first.
     */
    public function all(): array;
}
