<?php

declare(strict_types=1);

namespace Lares\Training\Command\ConnectGarmin;

use Lares\Core\Command\Command;
use Lares\Core\Model\Person;

// A person logged in to Garmin, for the first time or again.
final readonly class ConnectGarmin implements Command
{
    public function __construct(
        public Person\Id $person,
        #[\SensitiveParameter]
        public string $sealed,
        public string $name = '',
    ) {}
}
