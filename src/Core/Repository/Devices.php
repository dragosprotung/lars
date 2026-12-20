<?php

declare(strict_types=1);

namespace Lares\Core\Repository;

use Lares\Core\Model\Device;
use Lares\Core\Model\Person;

interface Devices
{
    public function find(Device\Id $id): ?Device;

    /**
     * @return list<Device>
     */
    public function of(Person\Id $person): array;

    public function add(Device $device): void;

    public function remove(Device $device): void;
}
