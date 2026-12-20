<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Device;
use Lares\Core\Repository\Devices as DevicesInterface;
use Override;

final readonly class Devices implements DevicesInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    #[Override]
    public function find(Device\Id $id): ?Device
    {
        return $this->entityManager->find(Device::class, $id->asString());
    }

    #[Override]
    public function add(Device $device): void
    {
        $this->entityManager->persist($device);
    }

    #[Override]
    public function remove(Device $device): void
    {
        $this->entityManager->remove($device);
    }
}
