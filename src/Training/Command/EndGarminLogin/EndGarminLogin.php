<?php

declare(strict_types=1);

namespace Lares\Training\Command\EndGarminLogin;

use Lares\Core\Command\Command;
use Lares\Core\Model\Person;

// Garmin takes that login no more.
final readonly class EndGarminLogin implements Command
{
    public function __construct(
        public Person\Id $person,
        #[\SensitiveParameter]
        public ?string $was,
    ) {}
}
