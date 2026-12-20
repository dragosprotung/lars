<?php

declare(strict_types=1);

namespace Lares\Core\Command\EndDevice;

use Lares\Core\Command\Command;
use Lares\Core\Model\Device;

// A device is no longer remembered: its person signed out, it ran out, or its token was copied.
final readonly class EndDevice implements Command
{
    public function __construct(
        public Device\Id $device,
    ) {}
}
