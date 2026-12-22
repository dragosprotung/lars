<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Infrastructure\Import;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Command\CommandBus;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Core\Projection\People;
use Lares\Training\Infrastructure\Console\Import;
use Lares\Training\Infrastructure\Import\ActivityEntry;
use Lares\Training\Infrastructure\Import\AthleteFile;
use Lares\Training\Infrastructure\Import\ImportAthleteHandler;
use Lares\Training\Infrastructure\Import\PlanFile;
use Lares\Training\Infrastructure\Import\RaceEntry;
use Lares\Training\Infrastructure\Import\SessionEntry;
use Lares\Training\Infrastructure\Import\WeighInEntry;
use Lares\Training\Infrastructure\Import\WellnessEntry;
use Lares\Training\Infrastructure\Import\WorkoutEntry;
use Lares\Training\Model\Athlete;
use Lares\Training\Model\Athlete\Metric;
use Lares\Training\Model\Garmin\Activity;
use Lares\Training\Model\Garmin\WeighIn;
use Lares\Training\Model\Garmin\Wellness;
use Lares\Training\Model\Garmin\Workout;
use Lares\Training\Model\Race;
use Lares\Training\Model\Season;
use Lares\Training\Model\Season\Entry;
use Lares\Training\Model\Session;
use Lares\Training\Model\Session\GarminWorkout;
use Lares\Training\Model\Session\ZwiftWorkout;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Type;
use Psl\Vec;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Style\SymfonyStyle;

#[CoversClass(Import::class)]
#[CoversClass(AthleteFile::class)]
#[CoversClass(ImportAthleteHandler::class)]
#[CoversClass(PlanFile::class)]
#[CoversClass(RaceEntry::class)]
#[CoversClass(SessionEntry::class)]
#[CoversClass(ActivityEntry::class)]
#[CoversClass(WeighInEntry::class)]
#[CoversClass(WellnessEntry::class)]
#[CoversClass(WorkoutEntry::class)]
final class ImportTest extends KernelTestCase
{
    private const string FOLDER = __DIR__ . '/athlete';

    private EntityManagerInterface $entityManager;
    private Person\Id $dragos;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->entityManager = $this->getContainerService(EntityManagerInterface::class);
        $this->dragos = Type\instance_of(Person::class)
            ->assert($this->getContainerService(People::class)->withAccount('dragos'))->id();
    }

    public function testAnAthleteIsTakenOverWithTheWholePlan(): void
    {
        self::assertSame(Command::SUCCESS, $this->import());

        $athlete = $this->entityManager->find(Athlete::class, $this->dragos->asString());
        self::assertSame(250.0, $athlete?->current(Metric::BikeFtp)?->value);
        self::assertSame(140.0, $athlete->zones()->bike[0]->max);
        self::assertSame(170.0, $athlete->zones()->heartRateRun[0]->min);

        $season = $this->all(Season::class)[0];
        $races = $this->all(Race::class, ['day' => 'ASC']);
        self::assertTrue($season->athlete()->equals($this->dragos));
        self::assertSame('2026-11-16', $season->start()?->asString());
        self::assertTrue($season->goals()[0]->race?->equals($races[1]->id()));
        self::assertNull($season->goals()[1]->race);
        self::assertSame(20.0, $season->constraints()->maxHoursPerWeek);
        self::assertSame(40.0, $season->phases()[0]->split->bike);
        self::assertSame(8.5, $season->weeks()[0]->hours);
        self::assertSame('Lead-in', $season->batches()[0]->name);
        self::assertSame(
            ['Plan made', 'Plan changed'],
            Vec\map($season->log(), static fn(Entry $entry): string => $entry->note),
        );
        self::assertSame(150, $races[0]->course()[1]->seconds ?? null);
        self::assertTrue($races[0]->asksToSignUp(Day::of(2027, 1, 10)));
        self::assertFalse($races[0]->event()->confirmed);
        self::assertSame(18_000, $races[1]->aim()->seconds);
        self::assertTrue($races[1]->isSignedUp());
    }

    public function testSessionsKeepTheOrderOfTheirDayAndWhatWasSaidOfThem(): void
    {
        $this->import();

        [$test, $swim, $ride] = $this->all(Session::class, ['day' => 'ASC', 'position' => 'ASC']);

        self::assertSame(['Swim test', 0], [$test->definition()->title, $test->position()]);
        self::assertEquals(new GarminWorkout(1_765_567_451), $test->definition()->workout);
        self::assertSame(['Swim', 1], [$swim->definition()->title, $swim->position()]);
        self::assertTrue($swim->isSkipped());
        self::assertSame(['Ride', 0], [$ride->definition()->title, $ride->position()]);
        self::assertEquals(new ZwiftWorkout('Z2 Steady'), $ride->definition()->workout);
        self::assertSame(60.5, $ride->done()?->amount->minutes);
        self::assertSame(25_111_787_107, $ride->done()?->activity);
    }

    public function testWhatGarminSaidIsTakenOver(): void
    {
        $this->import();

        $activity = $this->all(Activity::class)[0];
        self::assertSame(25_111_787_107, $activity->id());
        self::assertSame('18:45', $activity->start()?->asString());
        self::assertSame(73.0, $activity->effort()->load);

        $workout = $this->all(Workout::class)[0];
        self::assertSame('2026-12-10', $workout->removed()?->asString());
        self::assertSame('free', $workout->content()->steps[0]->swim?->stroke);
        $repeat = $workout->content()->steps[1]->repeat;
        self::assertSame(4, $repeat?->times);
        self::assertTrue($repeat->skipLastRest);
        self::assertSame(1.2, $repeat->steps[0]->target?->high);
        self::assertSame(70.0, $repeat->steps[0]->second?->high);
        self::assertSame('lap.button', $repeat->steps[1]->end?->kind);

        $day = $this->all(Wellness::class)[0];
        self::assertSame(1_796_159_217, $day->readAt()->getSeconds());
        self::assertSame(40.0, $day->readings()->heartRateVariability?->lastNight);
        self::assertNull($day->readings()->bodyBattery);
        self::assertSame(80.0, $this->all(WeighIn::class)[0]->kg());
    }

    public function testASecondTimeTakesThePlaceOfTheFirstOnlyWhenAskedTo(): void
    {
        $other = Person\Id::generate();
        $this->entityManager->persist(new Season(Season\Id::generate(), $other, '2027'));
        $this->entityManager->flush();
        $this->import();

        self::assertSame(Command::FAILURE, $this->import());
        self::assertSame(Command::SUCCESS, $this->import(replace: true));

        self::assertCount(2, $this->all(Season::class));
        self::assertCount(1, $this->all(Athlete::class));
        self::assertCount(2, $this->all(Entry::class));
        self::assertCount(2, $this->all(Race::class));
        self::assertCount(3, $this->all(Session::class));
        self::assertCount(1, $this->all(Activity::class));
    }

    public function testWhatCanNotBeReadLeavesEverythingAsItWas(): void
    {
        $this->import();

        self::assertSame(Command::FAILURE, $this->import(__DIR__, replace: true));

        self::assertCount(1, $this->all(Season::class));
        self::assertCount(3, $this->all(Session::class));
    }

    private function import(string $folder = self::FOLDER, bool $replace = false): int
    {
        $import = new Import(
            $this->getContainerService(People::class),
            $this->getContainerService(CommandBus::class),
            $this->entityManager,
        );
        $result = $import(
            new SymfonyStyle(new ArrayInput([]), new BufferedOutput()),
            account: 'dragos',
            folder: $folder,
            replace: $replace,
        );
        $this->entityManager->clear();

        return $result;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $model
     * @param array<string, 'ASC'> $order
     *
     * @return list<T>
     */
    private function all(string $model, array $order = []): array
    {
        return Vec\values($this->entityManager->getRepository($model)->findBy([], $order));
    }
}
