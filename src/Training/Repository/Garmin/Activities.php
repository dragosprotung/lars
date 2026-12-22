<?php

declare(strict_types=1);

namespace Lares\Training\Repository\Garmin;

use Lares\Training\Model\Garmin\Activity;

interface Activities
{
    public function find(int $id): ?Activity;

    public function add(Activity $activity): void;

    public function remove(Activity $activity): void;
}
