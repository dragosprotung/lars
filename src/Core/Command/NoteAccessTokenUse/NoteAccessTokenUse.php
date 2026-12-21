<?php

declare(strict_types=1);

namespace Lares\Core\Command\NoteAccessTokenUse;

use Lares\Core\Command\Command;
use Lares\Core\Model\AccessToken;

// A token let a program in: when it was last used is what tells a forgotten one from one in use.
final readonly class NoteAccessTokenUse implements Command
{
    public function __construct(
        #[\SensitiveParameter]
        public AccessToken\Id $token,
    ) {}
}
