<?php

declare(strict_types=1);

namespace Lares\Core\Command\RenewDevice;

use Lares\Core\Command\Command;
use Lares\Core\Model\Device;

// A remembered device was let in on its token and gets the next one.
final readonly class RenewDevice implements Command
{
    public function __construct(
        public Device\Id $device,
        #[\SensitiveParameter]
        public Device\Token $token,
    ) {}
}
