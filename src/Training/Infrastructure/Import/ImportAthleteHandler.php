<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Import;

use Closure;
use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Command\CommandHandler;
use Lares\Core\Model\Person;
use Lares\Training\Infrastructure\Fields;
use Lares\Training\Infrastructure\Garmin\ActivityEntry;
use Lares\Training\Infrastructure\Garmin\WeighInEntry;
use Lares\Training\Infrastructure\Garmin\WellnessEntry;
use Lares\Training\Infrastructure\Garmin\WorkoutEntry;
use Lares\Training\Infrastructure\Unreadable;
use Lares\Training\Model\Athlete;
use Lares\Training\Model\Garmin\Activity;
use Lares\Training\Model\Garmin\WeighIn;
use Lares\Training\Model\Garmin\Wellness;
use Lares\Training\Model\Garmin\Workout;
use Lares\Training\Model\Race;
use Lares\Training\Model\Season;
use Lares\Training\Model\Session;
use Psl\File;
use Psl\Filesystem;
use Psl\Json;
use Psl\Vec;

final readonly class ImportAthleteHandler implements CommandHandler
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function __invoke(ImportAthlete $command): void
    {
        $person = $command->person;
        $folder = $command->folder;

        $this->forget($person);
        $this->entityManager->persist(self::file($folder
        . '/athlete.json', static fn(Fields $file): Athlete => AthleteFile::read($file, $person)));

        foreach (Vec\sort(Filesystem\read_directory($folder . '/seasons')) as $season) {
            $plan = self::file($season . '/plan.json', static fn(Fields $file): Plan => PlanFile::read($file, $person));
            $this->keep([$plan->season, ...$plan->races, ...$plan->sessions]);
        }

        $this->keep(self::entries(
            $folder . '/activities.json',
            'entries',
            static fn(Fields $entry): Activity => ActivityEntry::read($entry, $person),
        ));
        $this->keep(self::entries(
            $folder . '/workouts.json',
            'workouts',
            static fn(Fields $entry): Workout => WorkoutEntry::read($entry, $person),
        ));
        $this->keep(self::entries(
            $folder . '/wellness.json',
            'entries',
            static fn(Fields $entry): Wellness => WellnessEntry::read($entry, $person),
        ));
        $this->keep(self::entries(
            $folder . '/weight.json',
            'entries',
            static fn(Fields $entry): WeighIn => WeighInEntry::read($entry, $person),
        ));
    }

    private function forget(Person\Id $person): void
    {
        $theirs =
            ' WHERE one.season IN (SELECT season.id FROM ' . Season::class . ' season WHERE season.athlete = :person)';

        foreach ([
            Session::class => $theirs,
            Race::class => $theirs,
            // The log goes with its season.
            Season::class => ' WHERE one.athlete = :person',
            Activity::class => ' WHERE one.athlete = :person',
            Workout::class => ' WHERE one.athlete = :person',
            Wellness::class => ' WHERE one.athlete = :person',
            WeighIn::class => ' WHERE one.athlete = :person',
            Athlete::class => ' WHERE one.person = :person',
        ] as $model => $which) {
            $this->entityManager
                ->createQuery('DELETE FROM ' . $model . ' one' . $which)
                ->setParameter('person', $person->asString())
                ->execute();
        }
    }

    /**
     * @param list<object> $models
     */
    private function keep(array $models): void
    {
        foreach ($models as $model) {
            $this->entityManager->persist($model);
        }
    }

    /**
     * @template T
     *
     * @param non-empty-string $file
     * @param Closure(Fields): T $read
     *
     * @return list<T>
     */
    private static function entries(string $file, string $name, Closure $read): array
    {
        return self::file($file, static function (Fields $fields) use ($name, $read): array {
            $fields->ignore('$schema');
            $fields->ignore('pulledAt');

            return $fields->objects($name, $read);
        });
    }

    /**
     * @template T
     *
     * @param non-empty-string $file
     * @param Closure(Fields): T $read
     *
     * @return T
     */
    private static function file(string $file, Closure $read): mixed
    {
        if (!Filesystem\is_file($file)) {
            throw Unreadable::missing($file);
        }

        return Fields::of(Json\decode(File\read($file)), Filesystem\get_basename($file), $read);
    }
}
