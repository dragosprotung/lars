<?php

declare(strict_types=1);

namespace Lares\Core\Command\RememberDevice;

use Lares\Core\Command\Command;
use Lares\Core\Model\Device;
use Lares\Core\Model\Person;

// A person signed in at the provider on a browser, which is remembered from now on.
final readonly class RememberDevice implements Command
{
    /**
     * @param non-empty-string $name
     */
    public function __construct(
        public Device\Id $device,
        public Person\Id $person,
        public string $name,
        #[\SensitiveParameter]
        public Device\Token $token,
    ) {}
}
