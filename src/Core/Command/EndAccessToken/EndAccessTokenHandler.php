<?php

declare(strict_types=1);

namespace Lares\Core\Command\EndAccessToken;

use Lares\Core\Command\CommandHandler;
use Lares\Core\Repository\AccessTokens;

final readonly class EndAccessTokenHandler implements CommandHandler
{
    public function __construct(
        private AccessTokens $tokens,
    ) {}

    public function __invoke(EndAccessToken $command): void
    {
        $token = $this->tokens->find($command->token);
        // Someone else's token is none of theirs to end: nothing happens, and nothing is said about it.
        if ($token === null || $command->onlyOf !== null && !$token->person()->equals($command->onlyOf)) {
            return;
        }

        $this->tokens->remove($token);
    }
}
