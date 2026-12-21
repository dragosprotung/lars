<?php

declare(strict_types=1);

namespace Lares\Core\Command\MakeAccessToken;

use Lares\Core\Clock;
use Lares\Core\Command\CommandHandler;
use Lares\Core\Model\AccessToken;
use Lares\Core\Repository\AccessTokens;

final readonly class MakeAccessTokenHandler implements CommandHandler
{
    public function __construct(
        private AccessTokens $tokens,
        private Clock $clock,
    ) {}

    public function __invoke(MakeAccessToken $command): void
    {
        $this->tokens->add(
            new AccessToken($command->token, $command->person, $command->name, $command->secret, $this->clock->now()),
        );
    }
}
