<?php

declare(strict_types=1);

namespace Lares\Core\Command\NoteAccessTokenUse;

use Lares\Core\Clock;
use Lares\Core\Command\CommandHandler;
use Lares\Core\Repository\AccessTokens;

final readonly class NoteAccessTokenUseHandler implements CommandHandler
{
    public function __construct(
        private AccessTokens $tokens,
        private Clock $clock,
    ) {}

    public function __invoke(NoteAccessTokenUse $command): void
    {
        $this->tokens->find($command->token)?->noteUse($this->clock->now());
    }
}
