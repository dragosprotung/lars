<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Console;

use Minishlink\WebPush\VAPID;
use Psl\Type;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `lares:push:keys` makes the pair of keys Lares signs its notifications with, and prints them as lines for `.env`.
 * It keeps nothing itself. Made once: with another pair, every browser that allowed notifications has to allow them again.
 */
#[AsCommand(name: 'lares:push:keys', description: 'Makes the key pair for notifications, as lines for .env')]
final readonly class MakePushKeys
{
    public function __invoke(SymfonyStyle $io): int
    {
        $keys = Type\shape([
            'publicKey' => Type\non_empty_string(),
            'privateKey' => Type\non_empty_string(),
        ])->coerce(VAPID::createVapidKeys());

        $io->writeln('PUSH_PUBLIC_KEY=' . $keys['publicKey']);
        $io->writeln('PUSH_PRIVATE_KEY=' . $keys['privateKey']);
        $io->writeln('PUSH_CONTACT=');
        $io->newLine();
        $io->note(
            'PUSH_CONTACT is whom a push service may turn to about what is sent: a mailto: address or a web address. Without all three, no device is offered notifications.',
        );

        return Command::SUCCESS;
    }
}
