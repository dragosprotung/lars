<?php

declare(strict_types=1);

namespace Lares\Core\Repository;

use Lares\Core\Model\Device;

interface Devices
{
    public function find(Device\Id $id): ?Device;

    public function add(Device $device): void;

    public function remove(Device $device): void;
}
