<?php

declare(strict_types=1);

namespace Lares\Training\Repository\Garmin;

use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Connection;

interface Connections
{
    public function find(Person\Id $person): ?Connection;

    public function add(Connection $connection): void;

    public function remove(Connection $connection): void;
}
