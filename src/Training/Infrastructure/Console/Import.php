<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Console;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Command\CommandBus;
use Lares\Core\Projection\People;
use Lares\Training\Infrastructure\Import\ImportAthlete;
use Lares\Training\Infrastructure\Unreadable;
use Lares\Training\Model\Garmin\Activity;
use Lares\Training\Model\Garmin\WeighIn;
use Lares\Training\Model\Garmin\Wellness;
use Lares\Training\Model\Garmin\Workout;
use Lares\Training\Model\Impossible;
use Lares\Training\Model\Race;
use Lares\Training\Model\Season;
use Lares\Training\Model\Season\Entry;
use Lares\Training\Model\Session;
use Psl\Type;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `training:import` takes over an athlete from the old training platform. It can be run again until the move is done,
 * and is taken out afterwards, with the folder `Import/` beside it.
 */
#[AsCommand(name: 'training:import', description: 'Takes over an athlete from the old training platform')]
final readonly class Import
{
    /** @var array<string, class-string> */
    private const array KEPT = [
        'Seasons' => Season::class,
        'Log entries' => Entry::class,
        'Races' => Race::class,
        'Sessions' => Session::class,
        'Activities' => Activity::class,
        'Workouts' => Workout::class,
        'Days of wellness' => Wellness::class,
        'Weigh-ins' => WeighIn::class,
    ];

    public function __construct(
        private People $people,
        private CommandBus $commands,
        private EntityManagerInterface $entityManager,
    ) {}

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'Whose data it becomes: the person\'s account at the sign-in provider')]
        string $account,
        #[Argument(description: 'The athlete\'s folder on the old platform, with athlete.json in it')]
        string $folder,
        #[Option(description: 'Put it in the place of what is here already, and lose what was changed here since')]
        bool $replace = false,
    ): int {
        $person = $this->people->withAccount($account);

        if ($person === null) {
            $io->error('Nobody of the house signs in as "' . $account . '".');

            return Command::FAILURE;
        }

        $seasons = $this->entityManager->getRepository(Season::class)->count(['athlete' => $person->id()->asString()]);

        if ($seasons > 0 && !$replace) {
            $io->error($person->name() . ' has a season here already. With --replace it is lost and taken over anew.');

            return Command::FAILURE;
        }

        try {
            $this->commands->dispatch(new ImportAthlete($person->id(), Type\non_empty_string()->assert($folder)));
        } catch (Unreadable|Impossible $exception) {
            $io->error($exception->getMessage());
            $io->note('Nothing was changed.');

            return Command::FAILURE;
        }

        $kept = [];

        foreach (self::KEPT as $name => $model) {
            $kept[] = [$name, $this->entityManager->getRepository($model)->count()];
        }

        $io->table(['Kept in all', ''], $kept);
        $io->success('Taken over as ' . $person->name() . '.');

        return Command::SUCCESS;
    }
}
