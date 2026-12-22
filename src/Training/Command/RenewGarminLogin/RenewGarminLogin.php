<?php

declare(strict_types=1);

namespace Lares\Training\Command\RenewGarminLogin;

use Lares\Core\Command\Command;
use Lares\Core\Model\Person;

// Garmin renewed a login: the new one holds, and the one before no more.
final readonly class RenewGarminLogin implements Command
{
    public function __construct(
        public Person\Id $person,
        #[\SensitiveParameter]
        public string $was,
        #[\SensitiveParameter]
        public string $sealed,
    ) {}
}
