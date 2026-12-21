<?php

declare(strict_types=1);

namespace Lares\Core\Repository;

use Lares\Core\Model\AccessToken;

interface AccessTokens
{
    public function find(AccessToken\Id $id): ?AccessToken;

    public function withSecret(#[\SensitiveParameter] AccessToken\Secret $secret): ?AccessToken;

    public function add(#[\SensitiveParameter] AccessToken $token): void;

    public function remove(#[\SensitiveParameter] AccessToken $token): void;
}
