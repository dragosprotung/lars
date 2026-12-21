<?php

declare(strict_types=1);

namespace Lares\Core\Command\EndAccessToken;

use Lares\Core\Command\Command;
use Lares\Core\Model\AccessToken;
use Lares\Core\Model\Person;

// A token lets nobody in any more. With a person named, only a token of theirs is ended.
final readonly class EndAccessToken implements Command
{
    public function __construct(
        #[\SensitiveParameter]
        public AccessToken\Id $token,
        public ?Person\Id $onlyOf = null,
    ) {}
}
