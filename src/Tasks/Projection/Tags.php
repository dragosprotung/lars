<?php

declare(strict_types=1);

namespace Lares\Tasks\Projection;

use Lares\Tasks\Model\Tag;

interface Tags
{
    /**
     * @return list<Tag> By name.
     */
    public function all(): array;
}
