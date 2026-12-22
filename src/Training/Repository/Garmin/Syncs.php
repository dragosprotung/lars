<?php

declare(strict_types=1);

namespace Lares\Training\Repository\Garmin;

use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Part;
use Lares\Training\Model\Garmin\Sync;

interface Syncs
{
    public function find(Person\Id $athlete, Part $part): ?Sync;

    public function add(Sync $sync): void;
}
