<?php

declare(strict_types=1);

namespace Lares\Core\Command\StopNotifications;

use Lares\Core\Command\Command;
use Lares\Core\Model\Device;
use Lares\Core\Model\Person;

// A device takes no notifications any more: its person said so, or its browser is no longer known.
final readonly class StopNotifications implements Command
{
    public function __construct(
        public Person\Id $person,
        public Device\Id $device,
    ) {}
}
