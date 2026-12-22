<?php

declare(strict_types=1);

namespace Lares\Training\Model\Session;

use Lares\Core\Model\Identity\Ulid;
use Lares\Core\Model\Identity\UlidIdentity;

final readonly class Id implements UlidIdentity
{
    use Ulid;
}
