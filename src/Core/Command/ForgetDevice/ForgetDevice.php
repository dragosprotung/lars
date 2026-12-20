<?php

declare(strict_types=1);

namespace Lares\Core\Command\ForgetDevice;

use Lares\Core\Command\Command;
use Lares\Core\Model\Device;
use Lares\Core\Model\Person;

// A person signed one of their devices out, from wherever they are.
final readonly class ForgetDevice implements Command
{
    public function __construct(
        public Person\Id $person,
        public Device\Id $device,
    ) {}
}
