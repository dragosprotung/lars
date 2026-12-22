<?php

declare(strict_types=1);

namespace Lares\Training\Repository;

use Lares\Training\Model\Race;

interface Races
{
    public function find(Race\Id $id): ?Race;

    public function add(Race $race): void;

    public function remove(Race $race): void;
}
