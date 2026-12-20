<?php

declare(strict_types=1);

namespace Lares\Core\Infrastructure\Console;

use Lares\Core\Infrastructure\Doctrine\DatabaseCopy;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `lares:database:copy <file>` writes one copy to that file, for the nightly backup.
 * `lares:database:copy --dated=<folder> --keep=5` writes one named by date and time and keeps the newest five, for a deploy.
 */
#[AsCommand(name: 'lares:database:copy', description: 'Copies the database into a file, safely while the app runs')]
final readonly class CopyDatabase
{
    public function __construct(
        private DatabaseCopy $copy,
    ) {}

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'The file to write the copy to')]
        ?string $file = null,
        #[Option(description: 'A folder to write a copy named by date and time into')]
        ?string $dated = null,
        #[Option(description: 'With --dated: how many of the newest copies stay')]
        int $keep = 5,
    ): int {
        if (($file === null || $file === '') === ($dated === null || $dated === '')) {
            $io->error('Give either a file, or a folder with --dated.');

            return Command::INVALID;
        }

        if ($dated !== null && $dated !== '') {
            if ($keep < 1) {
                $io->error('--keep is at least 1.');

                return Command::INVALID;
            }

            $io->success('Copied to ' . $this->copy->dated($dated, $keep));

            return Command::SUCCESS;
        }

        if ($file !== null && $file !== '') {
            $this->copy->to($file);
            $io->success('Copied to ' . $file);
        }

        return Command::SUCCESS;
    }
}
