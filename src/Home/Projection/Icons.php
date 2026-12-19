<?php

declare(strict_types=1);

namespace Lares\Home\Projection;

use Lares\Home\Model\Icon;

interface Icons
{
    public function find(string $hash): ?Icon;
}
