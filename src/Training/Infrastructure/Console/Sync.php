<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Console;

use Lares\Core\Projection\People;
use Lares\Training\Garmin\Syncing;
use Lares\Training\Model\Garmin\Part;
use Lares\Training\Projection\GarminSyncs;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

// Copies every connected athlete's Garmin now: what the worker does twice a day in production.
#[AsCommand(name: 'training:sync', description: 'Copies every athlete\'s Garmin now')]
final readonly class Sync
{
    public function __construct(
        private GarminSyncs $syncs,
        private People $people,
        private Syncing $syncing,
    ) {}

    public function __invoke(SymfonyStyle $io): int
    {
        $rows = [];

        foreach ($this->syncs->athletes() as $athlete) {
            foreach (Part::cases() as $part) {
                $this->syncing->run($athlete, $part);
                $state = $this->syncs->of($athlete)[$part->value] ?? null;
                $rows[] = [$this->people->find($athlete)?->name(), $part->value, $state?->trouble(), $state?->detail()];
            }
        }

        $io->table(['Athlete', 'Part', 'Trouble', 'About'], $rows);

        return Command::SUCCESS;
    }
}
