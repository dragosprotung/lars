<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Infrastructure\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Infrastructure\Doctrine\BatchesType;
use Lares\Training\Infrastructure\Doctrine\ConstraintsType;
use Lares\Training\Infrastructure\Doctrine\CourseType;
use Lares\Training\Infrastructure\Doctrine\GoalsType;
use Lares\Training\Infrastructure\Doctrine\PhasesType;
use Lares\Training\Infrastructure\Doctrine\ThresholdsType;
use Lares\Training\Infrastructure\Doctrine\WeeksType;
use Lares\Training\Infrastructure\Doctrine\ZonesType;
use Lares\Training\Infrastructure\Repository\Athletes as AthletesRepository;
use Lares\Training\Infrastructure\Repository\Races as RacesRepository;
use Lares\Training\Infrastructure\Repository\Seasons as SeasonsRepository;
use Lares\Training\Infrastructure\Repository\Sessions as SessionsRepository;
use Lares\Training\Model\Athlete;
use Lares\Training\Model\Athlete\Metric;
use Lares\Training\Model\Athlete\Threshold;
use Lares\Training\Model\Athlete\Zone;
use Lares\Training\Model\Athlete\Zones;
use Lares\Training\Model\Race;
use Lares\Training\Model\Race\Aim;
use Lares\Training\Model\Race\Discipline;
use Lares\Training\Model\Race\Event;
use Lares\Training\Model\Race\Leg;
use Lares\Training\Model\Race\Priority;
use Lares\Training\Model\Race\Transition;
use Lares\Training\Model\Season;
use Lares\Training\Model\Season\Batch;
use Lares\Training\Model\Season\Batch\Status;
use Lares\Training\Model\Season\Constraints;
use Lares\Training\Model\Season\Entry;
use Lares\Training\Model\Season\Goal;
use Lares\Training\Model\Season\Phase;
use Lares\Training\Model\Season\Span;
use Lares\Training\Model\Season\Split;
use Lares\Training\Model\Season\Week;
use Lares\Training\Model\Season\Week\Type;
use Lares\Training\Model\Session;
use Lares\Training\Model\Session\Amount;
use Lares\Training\Model\Session\Definition;
use Lares\Training\Model\Session\Done;
use Lares\Training\Model\Session\GarminWorkout;
use Lares\Training\Model\Session\ZwiftWorkout;
use Lares\Training\Model\Sport;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Vec;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;

// What makes up a plan, written to the database and read from it again.
#[CoversClass(AthletesRepository::class)]
#[CoversClass(RacesRepository::class)]
#[CoversClass(SeasonsRepository::class)]
#[CoversClass(SessionsRepository::class)]
#[CoversClass(BatchesType::class)]
#[CoversClass(ConstraintsType::class)]
#[CoversClass(CourseType::class)]
#[CoversClass(GoalsType::class)]
#[CoversClass(PhasesType::class)]
#[CoversClass(ThresholdsType::class)]
#[CoversClass(WeeksType::class)]
#[CoversClass(ZonesType::class)]
final class PlanTest extends KernelTestCase
{
    public function testAnAthleteIsReadBackTheSame(): void
    {
        $person = Person\Id::generate();
        $threshold = new Threshold(Metric::RunThresholdPace, 273.0, Day::of(2026, 11, 12), 'Garmin (3.667 m/s)');
        $zones = new Zones(bike: [
            new Zone('Z1', 'Recovery', max: 152.0),
            new Zone('Z2', 'Endurance', 152.0, 207.5),
        ], heartRateRun: [new Zone('Z5', min: 173.0)]);
        $athlete = new Athlete($person);
        $athlete->measure($threshold);
        $athlete->divideInto($zones);
        new AthletesRepository($this->entityManager())->add($athlete);
        $this->writeAndForget();

        $kept = new AthletesRepository($this->entityManager())->find($person);

        self::assertTrue($kept?->person()->equals($person));
        self::assertEquals([$threshold], $kept->thresholds());
        self::assertEquals($zones, $kept->zones());
    }

    public function testASeasonIsReadBackTheSame(): void
    {
        $id = Season\Id::generate();
        $athlete = Person\Id::generate();
        $goals = [new Goal('Timisoara under 5 hours', 'sub 5:00:00', Race\Id::generate()), new Goal('Swim faster')];
        $constraints = new Constraints(null, 20.0, ['Tue: pool 19:00'], ['Swim speed'], ['No holidays', 'Grow slowly']);
        $phases = [
            new Phase('Prep', self::span('2026-11-16', '2026-12-06'), 'Easy', new Split(25.0, 40.0, 28.0, 7.0)),
            new Phase('Base 1', self::span('2026-12-07', '2027-01-31')),
        ];
        $weeks = [new Week(Day::of(2026, 12, 21), Type::RecoveryAfterRace, 9.5, 'Away')];
        $batches = [
            new Batch('Lead-in', self::span('2026-11-16', '2026-12-06'), Status::Done, Day::of(2026, 11, 16), 'Tests'),
            new Batch('Batch 1', self::span('2026-12-07', '2027-01-03')),
        ];

        $season = new Season($id, $athlete, '2027');
        $season->last(Day::of(2026, 11, 16), null);
        $season->aimFor($goals);
        $season->fitInto($constraints);
        $season->planPhases($phases);
        $season->planWeeks($weeks);
        $season->planBatches($batches);
        $season->note(Day::of(2026, 12, 21), 'Week set');
        $season->note(Day::of(2026, 12, 15), 'Plan made');
        $season->note(Day::of(2026, 12, 21), 'Week changed');
        new SeasonsRepository($this->entityManager())->add($season);
        $this->writeAndForget();

        $kept = new SeasonsRepository($this->entityManager())->find($id);

        self::assertNotNull($kept);
        self::assertTrue($kept->athlete()->equals($athlete));
        self::assertSame('2027', $kept->name());
        self::assertSame('2026-11-16', $kept->start()?->asString());
        self::assertNull($kept->end());
        self::assertEquals($goals, $kept->goals());
        self::assertEquals($constraints, $kept->constraints());
        self::assertEquals($phases, $kept->phases());
        self::assertEquals($weeks, $kept->weeks());
        self::assertEquals($batches, $kept->batches());
        self::assertSame(
            ['2026-12-15 Plan made', '2026-12-21 Week set', '2026-12-21 Week changed'],
            Vec\map($kept->log(), static fn(Entry $entry): string => $entry->day->asString() . ' ' . $entry->note),
        );
    }

    public function testARaceIsReadBackTheSame(): void
    {
        $id = Race\Id::generate();
        $event = new Event(
            'Timisoara Triathlon',
            Day::of(2027, 7, 17),
            Discipline::Triathlon,
            '70.3',
            'Timisoara, RO',
            ClockTime::of(7, 0),
            false,
            'https://timisoaratriathlon.ro/',
        );
        $aim = new Aim(Priority::A, 18_000, 'As fast as possible');
        $course = [new Leg(Sport::Swim, 1.95), new Transition('T1', 210), new Leg(Sport::Bike, 89.0)];
        $race = new Race($id, Season\Id::generate(), $event, $aim);
        $race->runOver($course);
        $race->notSignedUp(Day::of(2027, 1, 10));
        $race->isGarminEvent('44d2bfd8-6cfc-4d92-bd55-fa6d31c42937');
        $race->finishWith('4:58:12');
        $race->describe('River swim');
        new RacesRepository($this->entityManager())->add($race);
        $this->writeAndForget();

        $kept = new RacesRepository($this->entityManager())->find($id);

        self::assertNotNull($kept);
        self::assertEquals($event, $kept->event());
        self::assertEquals($aim, $kept->aim());
        self::assertEquals($course, $kept->course());
        self::assertFalse($kept->isSignedUp());
        self::assertSame('2027-01-10', $kept->signUpFrom()?->asString());
        self::assertSame('44d2bfd8-6cfc-4d92-bd55-fa6d31c42937', $kept->garminEvent());
        self::assertSame('4:58:12', $kept->result());
        self::assertSame('River swim', $kept->notes());
    }

    public function testASessionIsReadBackTheSame(): void
    {
        [$ridden, $swum] = [Session\Id::generate(), Session\Id::generate()];
        $season = Season\Id::generate();
        $day = Day::of(2026, 11, 30);
        $ride = new Definition(
            Sport::Bike,
            'Easy ride',
            new Amount(61.0, 30.5),
            new ZwiftWorkout('Endurance With Cadence Kicks', 'https://whatsonzwift.com/workouts'),
            'Keep it easy',
        );
        $swim = new Definition(Sport::Swim, workout: new GarminWorkout(25_099_938_264));
        $done = new Done(new Amount(62.5, 31.2), 128, 25_111_787_107);
        $first = new Session($ridden, $season, $day, 0, $ride);
        $first->complete($done);
        $second = new Session($swum, $season, $day, 1, $swim);
        $second->skip();
        new SessionsRepository($this->entityManager())->add($first);
        new SessionsRepository($this->entityManager())->add($second);
        $this->writeAndForget();

        $first = new SessionsRepository($this->entityManager())->find($ridden);
        $second = new SessionsRepository($this->entityManager())->find($swum);

        self::assertNotNull($first);
        self::assertTrue($first->season()->equals($season));
        self::assertSame('2026-11-30', $first->day()->asString());
        self::assertEquals($ride, $first->definition());
        self::assertEquals($done, $first->done());
        self::assertNotNull($second);
        self::assertSame(1, $second->position());
        self::assertEquals($swim, $second->definition());
        self::assertTrue($second->isSkipped());
    }

    private static function span(string $start, string $end): Span
    {
        return new Span(Day::fromString($start), Day::fromString($end));
    }

    private function writeAndForget(): void
    {
        $this->entityManager()->flush();
        $this->entityManager()->clear();
    }

    private function entityManager(): EntityManagerInterface
    {
        return $this->getContainerService(EntityManagerInterface::class);
    }
}
