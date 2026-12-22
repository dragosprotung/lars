<?php

declare(strict_types=1);

namespace Lares\Training\Projection;

use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Sync;

interface GarminSyncs
{
    /**
     * @return array<string, Sync> How each part of an athlete's Garmin stands, by the part. One that was never tried is not there.
     */
    public function of(Person\Id $athlete): array;

    /**
     * @return list<Person\Id> The athletes whose Garmin is connected and still takes their login.
     */
    public function athletes(): array;
}
