<?php

declare(strict_types=1);

namespace Lares\Core\Command\RenameDevice;

use Lares\Core\Command\Command;
use Lares\Core\Model\Device;
use Lares\Core\Model\Person;

// A person gave one of their devices a name of their own.
final readonly class RenameDevice implements Command
{
    /**
     * @param non-empty-string $name
     */
    public function __construct(
        public Person\Id $person,
        public Device\Id $device,
        public string $name,
    ) {}
}
