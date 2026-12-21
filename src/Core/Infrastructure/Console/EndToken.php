<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Console;

use InvalidArgumentException;
use Lares\Core\Command\CommandBus;
use Lares\Core\Command\EndAccessToken\EndAccessToken;
use Lares\Core\Model\AccessToken;
use Lares\Core\Repository\AccessTokens;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'lares:token:end', description: 'Ends a token: the program that holds it is let in no more')]
final readonly class EndToken
{
    public function __construct(
        private AccessTokens $tokens,
        private CommandBus $commands,
    ) {}

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'The token\'s id, as lares:token:list shows it')]
        string $id,
    ): int {
        try {
            $token = $this->tokens->find(AccessToken\Id::fromString($id));
        } catch (InvalidArgumentException) {
            $token = null;
        }

        if ($token === null) {
            $io->error('There is no token ' . $id . '.');

            return Command::FAILURE;
        }

        $this->commands->dispatch(new EndAccessToken($token->id()));
        $io->success('"' . $token->name() . '" is ended.');

        return Command::SUCCESS;
    }
}
