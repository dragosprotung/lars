<?php

declare(strict_types=1);

namespace Lares\Core\Model\AccessToken;

use Lares\Core\Model\Identity\Ulid;
use Lares\Core\Model\Identity\UlidIdentity;

final readonly class Id implements UlidIdentity
{
    use Ulid;
}
