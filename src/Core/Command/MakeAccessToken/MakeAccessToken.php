<?php

declare(strict_types=1);

namespace Lares\Core\Command\MakeAccessToken;

use Lares\Core\Command\Command;
use Lares\Core\Model\AccessToken;
use Lares\Core\Model\Person;

// A program is given the means to act as a person.
final readonly class MakeAccessToken implements Command
{
    /**
     * @param non-empty-string $name
     */
    public function __construct(
        #[\SensitiveParameter]
        public AccessToken\Id $token,
        public Person\Id $person,
        public string $name,
        #[\SensitiveParameter]
        public AccessToken\Secret $secret,
    ) {}
}
