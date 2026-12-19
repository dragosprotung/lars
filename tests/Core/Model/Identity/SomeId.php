<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Model\Identity;

use Lares\Core\Model\Identity\Ulid;
use Lares\Core\Model\Identity\UlidIdentity;

final readonly class SomeId implements UlidIdentity
{
    use Ulid;
}
