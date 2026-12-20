<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Projection;

use Lares\Core\Clock;
use Lares\Core\Model\Device;
use Lares\Core\Model\Person;
use Lares\Core\Projection\Devices as DevicesInterface;
use Lares\Core\Repository\Devices as DevicesRepository;
use Override;
use Psl\Vec;

final readonly class Devices implements DevicesInterface
{
    public function __construct(
        private DevicesRepository $devices,
        private Clock $clock,
    ) {}

    #[Override]
    public function of(Person\Id $person): array
    {
        $now = $this->clock->now();

        return Vec\filter($this->devices->of($person), static fn(Device $device): bool => !$device->isOver($now));
    }
}
