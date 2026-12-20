<?php

declare(strict_types=1);

namespace Lares\Tasks\Repository;

use Lares\Tasks\Model\Tag;

interface Tags
{
    public function find(Tag\Id $id): ?Tag;

    public function add(Tag $tag): void;

    public function remove(Tag $tag): void;
}
