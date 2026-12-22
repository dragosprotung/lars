<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Infrastructure\Repository\Garmin;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Infrastructure\Doctrine\ReadingsType;
use Lares\Training\Infrastructure\Doctrine\StepsType;
use Lares\Training\Infrastructure\Repository\Garmin\Activities as ActivitiesRepository;
use Lares\Training\Infrastructure\Repository\Garmin\WeighIns as WeighInsRepository;
use Lares\Training\Infrastructure\Repository\Garmin\WellnessDays as WellnessDaysRepository;
use Lares\Training\Infrastructure\Repository\Garmin\Workouts as WorkoutsRepository;
use Lares\Training\Model\Garmin\Activity;
use Lares\Training\Model\Garmin\Activity\Effort;
use Lares\Training\Model\Garmin\Activity\Kind;
use Lares\Training\Model\Garmin\WeighIn;
use Lares\Training\Model\Garmin\Wellness;
use Lares\Training\Model\Garmin\Wellness\BodyBattery;
use Lares\Training\Model\Garmin\Wellness\HeartRateVariability;
use Lares\Training\Model\Garmin\Wellness\Readiness;
use Lares\Training\Model\Garmin\Wellness\Readings;
use Lares\Training\Model\Garmin\Wellness\Sleep;
use Lares\Training\Model\Garmin\Wellness\Status;
use Lares\Training\Model\Garmin\Workout;
use Lares\Training\Model\Garmin\Workout\Content;
use Lares\Training\Model\Garmin\Workout\End;
use Lares\Training\Model\Garmin\Workout\Exercise;
use Lares\Training\Model\Garmin\Workout\Repeat;
use Lares\Training\Model\Garmin\Workout\Step;
use Lares\Training\Model\Garmin\Workout\Swim;
use Lares\Training\Model\Garmin\Workout\Target;
use Lares\Training\Model\Sport;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\DateTime\Timestamp;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;

// What is copied from Garmin, written to the database, read from it again and taken over anew.
#[CoversClass(ActivitiesRepository::class)]
#[CoversClass(WeighInsRepository::class)]
#[CoversClass(WellnessDaysRepository::class)]
#[CoversClass(WorkoutsRepository::class)]
#[CoversClass(ReadingsType::class)]
#[CoversClass(StepsType::class)]
final class CopiesTest extends KernelTestCase
{
    public function testAnActivityIsKeptUnderGarminsIdAndTakenOverAnew(): void
    {
        $id = 25_101_950_960;
        $day = Day::of(2026, 11, 16);
        $kind = new Kind('lap_swimming', Sport::Swim, 'Plan 7', race: true);
        $activities = new ActivitiesRepository($this->entityManager());
        $activities->add(
            new Activity(
                $id,
                Person\Id::generate(),
                $day,
                ClockTime::of(21, 0),
                $kind,
                new Effort(45.3, 1.8, 122, 54.9),
            ),
        );
        $this->writeAndForget();

        $kept = $activities->find($id);
        self::assertNotNull($kept);
        self::assertSame('21:00', $kept->start()?->asString());
        self::assertEquals($kind, $kept->kind());
        self::assertEquals(new Effort(45.3, 1.8, 122, 54.9), $kept->effort());

        $kept->takeOver($day, null, $kind, new Effort(44.0));
        $this->writeAndForget();

        self::assertNull($activities->find($id)?->start());
        self::assertEquals(new Effort(44.0), $activities->find($id)?->effort());
    }

    public function testAWorkoutIsReadBackWithTheStepsInsideItsSteps(): void
    {
        $content = new Content(
            '[Prep] Strength A',
            'strength_training',
            '2026-11-17T13:04:07.0',
            [
                new Step('warmup', 'Easy', new End('time', 300.0), target: new Target('heart.rate.zone', zone: 2.0)),
                new Step(
                    'repeat',
                    repeat: new Repeat(
                        3,
                        [
                            new Step(
                                'interval',
                                'per hand: 2 x 12 kg',
                                new End('reps', 10.0),
                                new Exercise('GOBLET_SQUAT', 'SQUAT', 23.5),
                            ),
                            new Step('repeat', repeat: new Repeat(2, [new Step('rest', end: new End('lap.button'))])),
                        ],
                        skipLastRest: true,
                    ),
                ),
                new Step(
                    'interval',
                    swim: new Swim('free', 'fins', 3.0),
                    target: new Target('power.zone', 180.0, 190.0),
                    second: new Target('cadence', 85.0, 95.0),
                ),
            ],
            'Twice a week',
            1800.0,
            2700.0,
            25.0,
        );
        $workouts = new WorkoutsRepository($this->entityManager());
        $workouts->add(new Workout(1_765_567_451, Person\Id::generate(), $content));
        $this->writeAndForget();

        self::assertEquals($content, $workouts->find(1_765_567_451)?->content());
    }

    public function testAWorkoutKeepsTheDayItWasFirstMissedUntilItIsBack(): void
    {
        $content = new Content('Plan 7', 'swimming', '2026-11-17', []);
        $workouts = new WorkoutsRepository($this->entityManager());
        $workout = new Workout(1, Person\Id::generate(), $content);
        $workout->miss(Day::of(2026, 12, 1));
        $workout->miss(Day::of(2026, 12, 2));
        $workouts->add($workout);
        $this->writeAndForget();

        self::assertSame('2026-12-01', $workouts->find(1)?->removed()?->asString());

        $workouts->find(1)?->takeOver($content);
        $this->writeAndForget();

        self::assertNotNull($workouts->find(1));
        self::assertNull($workouts->find(1)?->removed());
    }

    public function testADayOfAnAthleteIsKeptApartFromTheSameDayOfAnother(): void
    {
        [$one, $other] = [Person\Id::generate(), Person\Id::generate()];
        $day = Day::of(2026, 12, 20);
        $now = Timestamp::fromParts(1_797_800_000);
        $readings = new Readings(
            new Status('Overreaching', 'OVERREACHING_1', 897.0, 441.0, 'High'),
            new Readiness(33.0, 'Low', 'Rest', 40.0),
            new BodyBattery(46.0, 89.0, 39.0, 47.0, 53.0),
            new HeartRateVariability(28.0, 31.0, 'Unbalanced', 31.0, 40.0),
            new Sleep(87.0, 'Good', 511.0),
        );
        $days = new WellnessDaysRepository($this->entityManager());
        $days->add(new Wellness($one, $day, $readings, $now));
        $days->add(new Wellness($other, $day, new Readings(), $now));
        $this->writeAndForget();

        $kept = $days->find($one, $day);
        self::assertNotNull($kept);
        self::assertSame('2026-12-20', $kept->day()->asString());
        self::assertSame(1_797_800_000, $kept->readAt()->getSeconds());
        self::assertEquals($readings, $kept->readings());
        self::assertEquals(new Readings(), $days->find($other, $day)?->readings());
        self::assertNull($days->find($one, Day::of(2026, 12, 21)));
    }

    public function testAWeighInIsReadBackAndTakenOverAnew(): void
    {
        $athlete = Person\Id::generate();
        $day = Day::of(2026, 11, 15);
        $weighIns = new WeighInsRepository($this->entityManager());
        $weighIns->add(new WeighIn($athlete, $day, 91.0, 15.2, 'manual'));
        $this->writeAndForget();

        $kept = $weighIns->find($athlete, $day);
        self::assertSame(91.0, $kept?->kg());
        self::assertSame(15.2, $kept->bodyFat());
        self::assertSame('manual', $kept->source());

        $kept->takeOver(90.4, null, 'index_scale');
        $this->writeAndForget();

        self::assertSame(90.4, $weighIns->find($athlete, $day)?->kg());
        self::assertNull($weighIns->find($athlete, $day)?->bodyFat());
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
