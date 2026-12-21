<?php

declare(strict_types=1);

namespace Lares\Core\Command\AllowNotifications;

use Lares\Core\Command\Command;
use Lares\Core\Model\Device;
use Lares\Core\Model\Person;

// A person allowed notifications on one of their devices, and its browser said where it takes them.
final readonly class AllowNotifications implements Command
{
    public function __construct(
        public Person\Id $person,
        public Device\Id $device,
        public Device\Subscription $subscription,
    ) {}
}
