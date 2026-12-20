<?php

declare(strict_types=1);

namespace Lares\Core\Command\ForgetOtherDevices;

use Lares\Core\Command\Command;
use Lares\Core\Model\Device;
use Lares\Core\Model\Person;

// A person signed out everywhere but on the device they are on.
final readonly class ForgetOtherDevices implements Command
{
    /**
     * @param null|Device\Id $keep Null when they are on a browser that is not remembered: then every device goes.
     */
    public function __construct(
        public Person\Id $person,
        public ?Device\Id $keep,
    ) {}
}
