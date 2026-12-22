<?php

declare(strict_types=1);

namespace Lares\Training\Repository;

use Lares\Training\Model\Season;

interface Seasons
{
    public function find(Season\Id $id): ?Season;

    public function add(Season $season): void;
}
