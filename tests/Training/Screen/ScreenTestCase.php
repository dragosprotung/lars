<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Screen;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Tests\Core\User\SettingsTestCase;
use Lares\Training\Model\Athlete;
use Lares\Training\Model\Garmin\Activity;
use Lares\Training\Model\Garmin\Activity\Effort;
use Lares\Training\Model\Garmin\Activity\Kind;
use Lares\Training\Model\Garmin\Workout;
use Lares\Training\Model\Garmin\Workout\Content;
use Lares\Training\Model\Garmin\Workout\End;
use Lares\Training\Model\Garmin\Workout\Repeat;
use Lares\Training\Model\Garmin\Workout\Step;
use Lares\Training\Model\Garmin\Workout\Target;
use Lares\Training\Model\Race;
use Lares\Training\Model\Race\Aim;
use Lares\Training\Model\Race\Discipline;
use Lares\Training\Model\Race\Event;
use Lares\Training\Model\Race\Priority;
use Lares\Training\Model\Season;
use Lares\Training\Model\Season\Batch;
use Lares\Training\Model\Season\Span;
use Lares\Training\Model\Season\Week;
use Lares\Training\Model\Season\Week\Type;
use Lares\Training\Model\Session;
use Lares\Training\Model\Session\Amount;
use Lares\Training\Model\Session\Definition;
use Lares\Training\Model\Session\GarminWorkout;
use Lares\Training\Model\Session\ZwiftWorkout;
use Lares\Training\Model\Sport;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

// Training is looked at by Dragos, on Tuesday the 22nd of December 2026 at noon, with a small season of his.
abstract class ScreenTestCase extends SettingsTestCase
{
    use ClockSensitiveTrait;

    protected const string TODAY = '2026-12-22';
    protected const int RIDE = 25_111_787_107;

    protected function asDragos(): KernelBrowser
    {
        // Signed in by the real clock, which the provider's tokens are checked against.
        $client = $this->getClient();
        $this->signIn($client);

        self::mockTime(self::TODAY . ' 12:00:00 Europe/Berlin');

        return $client;
    }

    /**
     * Monday: a swim with a workout in Garmin, not done. Tuesday, today: a ride in Zwift, and a run nobody planned that was done.
     * Wednesday: a draft. A race to sign up for from Thursday on.
     *
     * @return Session The swim.
     */
    protected function season(): Session
    {
        $dragos = $this->person('dragos')->id();
        $season = new Season(Season\Id::generate(), $dragos, '2027');
        $season->planWeeks([new Week(Day::of(2026, 12, 21), Type::Load, 9.5, 'Away')]);
        $season->planBatches([new Batch('Batch 1', new Span(Day::of(2026, 12, 7), Day::of(2027, 1, 3)))]);
        $swim = new Session(
            Session\Id::generate(),
            $season->id(),
            Day::of(2026, 12, 21),
            0,
            new Definition(Sport::Swim, 'Plan 13', new Amount(60.0, 2.0), new GarminWorkout(1), 'Coach <b>plan</b>'),
        );
        $race = new Race(
            Race\Id::generate(),
            $season->id(),
            new Event('Vierlanden', Day::of(2027, 6, 20), Discipline::Triathlon, confirmed: false),
            new Aim(Priority::B, 9_000),
        );
        $race->notSignedUp(Day::of(2026, 12, 24));

        $this->keep(
            new Athlete($dragos),
            $season,
            $swim,
            new Session(
                Session\Id::generate(),
                $season->id(),
                Day::of(2026, 12, 22),
                0,
                new Definition(
                    Sport::Bike,
                    planned: new Amount(61.0),
                    workout: new ZwiftWorkout('Z2 Steady', 'https://zwift.test/z2'),
                ),
            ),
            new Session(
                Session\Id::generate(),
                $season->id(),
                Day::of(2026, 12, 23),
                0,
                new Definition(Sport::Run, 'Easy run', new Amount(30.0)),
            ),
            $race,
            new Activity(
                self::RIDE,
                $dragos,
                Day::of(2026, 12, 22),
                ClockTime::of(7, 30),
                new Kind('running', Sport::Run, 'Morning run'),
                new Effort(31.5, 5.37, 145, 103.6),
            ),
            new Workout(
                1,
                $dragos,
                new Content(
                    'Plan 13',
                    'swimming',
                    '2026-12-20',
                    [
                        new Step('warmup', end: new End('distance', 200.0)),
                        new Step(
                            'repeat',
                            repeat: new Repeat(
                                4,
                                [new Step(
                                    'interval',
                                    end: new End('distance', 100.0),
                                    target: new Target('pace.zone', 1.0, 1.25),
                                )],
                                skipLastRest: true,
                            ),
                        ),
                    ],
                    metres: 2000.0,
                    poolMetres: 25.0,
                ),
            ),
        );

        return $swim;
    }

    protected function keep(object ...$models): void
    {
        $entityManager = $this->getContainerService(EntityManagerInterface::class);

        foreach ($models as $model) {
            $entityManager->persist($model);
        }

        $entityManager->flush();
        $entityManager->clear();
    }
}
