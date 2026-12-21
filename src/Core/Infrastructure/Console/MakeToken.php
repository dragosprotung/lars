<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Console;

use Lares\Core\Command\CommandBus;
use Lares\Core\Command\MakeAccessToken\MakeAccessToken;
use Lares\Core\Model\AccessToken;
use Lares\Core\Projection\People;
use Psl\Str;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `lares:token:make <account> <name>` makes a token for the person who signs in under that account, and shows it once.
 * Whatever a program does with it, that person did.
 */
#[AsCommand(name: 'lares:token:make', description: 'Makes a token with which a program acts as a person')]
final readonly class MakeToken
{
    public function __construct(
        private People $people,
        private CommandBus $commands,
    ) {}

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'The account of the person it acts as')]
        string $account,
        #[Argument(description: 'What it is for, such as the program\'s name')]
        string $name,
    ): int {
        $person = $this->people->withAccount($account);
        if ($person === null) {
            $io->error('Nobody of the house signs in as ' . $account . '.');

            return Command::FAILURE;
        }

        $name = Str\trim($name);
        if ($name === '' || Str\length($name) > AccessToken::NAME_MAX_LENGTH) {
            $io->error('The name has between 1 and ' . AccessToken::NAME_MAX_LENGTH . ' characters.');

            return Command::INVALID;
        }

        $secret = AccessToken\Secret::generate();
        $this->commands->dispatch(new MakeAccessToken(AccessToken\Id::generate(), $person->id(), $name, $secret));

        $io->success('"' . $name . '" acts as ' . $person->name() . '. This is shown once:');
        $io->writeln($secret->text);

        return Command::SUCCESS;
    }
}
