<?php

declare(strict_types=1);

namespace Lares\Training\Command\DisconnectGarmin;

use Lares\Core\Command\Command;
use Lares\Core\Model\Person;

// A person takes their Garmin away from Lares. What was copied from it stays.
final readonly class DisconnectGarmin implements Command
{
    public function __construct(
        public Person\Id $person,
    ) {}
}
