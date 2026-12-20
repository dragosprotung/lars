<?php

declare(strict_types=1);

namespace Lares\Core\Projection;

use Lares\Core\Model\Device;
use Lares\Core\Model\Person;

interface Devices
{
    /**
     * The browsers a person is remembered on, the one used last first. One that has run out is left out.
     *
     * @return list<Device>
     */
    public function of(Person\Id $person): array;
}
