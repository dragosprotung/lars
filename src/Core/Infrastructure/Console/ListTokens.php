<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Console;

use Lares\Core\Model\AccessToken;
use Lares\Core\Model\House;
use Lares\Core\Projection\AccessTokens;
use Lares\Core\Projection\People;
use Psl\DateTime\DateTime;
use Psl\DateTime\Timestamp;
use Psl\Vec;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'lares:token:list', description: 'Lists the tokens with which programs act as people')]
final readonly class ListTokens
{
    public function __construct(
        private AccessTokens $tokens,
        private People $people,
    ) {}

    public function __invoke(SymfonyStyle $io): int
    {
        $io->table(['Id', 'Acts as', 'Name', 'Made', 'Last used'], Vec\map($this->tokens->all(), fn(
            #[\SensitiveParameter]
            AccessToken $token,
        ): array => [
            $token->id()->asString(),
            $this->people->find($token->person())?->name() ?? 'nobody of the house',
            $token->name(),
            self::written($token->createdAt()),
            self::written($token->usedAt()),
        ]));

        return Command::SUCCESS;
    }

    private static function written(?Timestamp $moment): string
    {
        return $moment === null ? 'never' : DateTime::fromTimestamp($moment, House::TIMEZONE)->format('dd.MM.y HH:mm');
    }
}
