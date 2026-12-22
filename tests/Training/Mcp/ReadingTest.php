<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Mcp;

use Lares\Core\Model\Calendar\Day;
use Lares\Tests\Training\Garmin\StandInGarmin;
use Lares\Training\Garmin\Account;
use Lares\Training\Garmin\Login;
use Lares\Training\Garmin\Reason;
use Lares\Training\Mcp\GarminSync;
use Lares\Training\Mcp\HealthList;
use Lares\Training\Mcp\LogList;
use Lares\Training\Mcp\SeasonGet;
use Lares\Training\Mcp\SessionGet;
use Lares\Training\Mcp\SessionsList;
use Lares\Training\Mcp\Training;
use Lares\Training\Mcp\Written;
use Lares\Training\Mcp\WrittenAthlete;
use Lares\Training\Mcp\WrittenSeason;
use Lares\Training\Mcp\WrittenSession;
use Lares\Training\Mcp\WrittenWorkout;
use Lares\Training\Model\Garmin\WeighIn;
use Lares\Training\Model\Garmin\Wellness;
use Lares\Training\Model\Garmin\Wellness\Readings;
use Lares\Training\Model\Garmin\Wellness\Sleep;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\DateTime\Timestamp;

#[CoversClass(GarminSync::class)]
#[CoversClass(HealthList::class)]
#[CoversClass(LogList::class)]
#[CoversClass(SeasonGet::class)]
#[CoversClass(SessionGet::class)]
#[CoversClass(SessionsList::class)]
#[CoversClass(Training::class)]
#[CoversClass(Written::class)]
#[CoversClass(WrittenAthlete::class)]
#[CoversClass(WrittenSeason::class)]
#[CoversClass(WrittenSession::class)]
#[CoversClass(WrittenWorkout::class)]
final class ReadingTest extends McpTestCase
{
    public function testTheSeasonIsToldAsItStandsToday(): void
    {
        $this->season();
        $answer = $this->call($this->asProgramOf(), 'season_get');

        self::assertSame(
            ['today' => '2026-12-22', 'weekday' => 'Tuesday', 'seasons' => ['2027'], 'season' => '2027'],
            self::only($answer, 'today', 'weekday', 'seasons', 'season'),
        );
        self::assertSame(['batch' => 'Batch 1', 'weekOfBatch' => 3], $answer['now'] ?? null);
        self::assertSame(
            [[
                'start' => '2026-12-21',
                'type' => 'load',
                'hours' => 9.5,
                'focus' => 'Away',
                'plannedHours' => 2.5,
                'doneHours' => 0.5,
            ]],
            $answer['weeks'] ?? null,
        );
        self::assertSame(
            [
                'name' => 'Vierlanden',
                'day' => '2027-06-20',
                'sport' => 'tri',
                'priority' => 'B',
                'goalTime' => '2:30:00',
                'signUpFrom' => '2026-12-24',
                'confirmed' => false,
                'signedUp' => false,
            ],
            self::without(self::rows($answer, 'races')[0] ?? [], 'id'),
        );
    }

    public function testTheSessionsOfTheseTwoWeeksAreListedWithWhatWasDone(): void
    {
        $swim = $this->season()->id()->asString();
        $answer = $this->call($this->asProgramOf(), 'sessions_list');

        self::assertSame(
            ['from' => '2026-12-21', 'until' => '2027-01-03', 'plannedHours' => 2.5, 'doneHours' => 0.5],
            self::only($answer, 'from', 'until', 'plannedHours', 'doneHours'),
        );
        $sessions = self::rows($answer, 'sessions');
        self::assertSame(
            [
                'id' => $swim,
                'day' => '2026-12-21',
                'weekday' => 'Monday',
                'place' => 1,
                'sport' => 'swim',
                'title' => 'Plan 13',
                'status' => 'missed',
                'planned' => ['minutes' => 60, 'km' => 2],
                'workout' => ['garmin' => 1],
                'notes' => 'Coach <b>plan</b>',
            ],
            $sessions[0] ?? null,
        );
        self::assertSame(
            [
                'title' => '',
                'status' => 'today',
                'planned' => ['minutes' => 61],
                'workout' => [
                    'zwift' => 'Z2 Steady',
                    'url' => 'https://zwift.test/z2',
                ],
            ],
            self::only($sessions[1] ?? [], 'title', 'status', 'planned', 'workout'),
        );
        self::assertSame(
            [
                'day' => '2026-12-22',
                'weekday' => 'Tuesday',
                'sport' => 'run',
                'title' => 'Morning run',
                'status' => 'extra',
                'done' => [
                    'minutes' => 31.5,
                    'km' => 5.37,
                    'heartRate' => 145,
                    'activity' => self::RIDE,
                    'load' => 103.6,
                    'activityName' => 'Morning run',
                    'activityType' => 'running',
                ],
            ],
            $sessions[2] ?? null,
        );
        self::assertTrue($sessions[3]['draft'] ?? null);
    }

    public function testTheListIsNarrowedDownByDaysAndSport(): void
    {
        $this->season();
        $client = $this->asProgramOf();

        self::assertCount(2, self::rows($this->call($client, 'sessions_list', ['sport' => 'Run']), 'sessions'));
        self::assertCount(1, self::rows($this->call($client, 'sessions_list', [
            'from' => '2026-12-21',
            'until' => '2026-12-21',
        ]), 'sessions'));
        self::assertSame('sport is one of swim, bike, run, strength, mobility, other.', $this->refused(
            $client,
            'sessions_list',
            ['sport' => 'golf'],
        ));
        self::assertSame('"21.12." is not a day: it is written as 2026-12-24.', $this->refused(
            $client,
            'sessions_list',
            ['from' => '21.12.'],
        ));
        self::assertSame('There is no season "2030". There are: 2027.', $this->refused($client, 'sessions_list', [
            'season' => '2030',
        ]));
    }

    public function testOneSessionComesWithTheStepsOfItsWorkout(): void
    {
        $swim = $this->season()->id()->asString();

        self::assertSame(
            [
                'id' => 1,
                'name' => 'Plan 13',
                'metres' => 2000,
                'poolMetres' => 25,
                'updated' => '2026-12-20',
                'steps' => [
                    ['step' => 'Warm-up', 'what' => '200 m'],
                    [
                        'step' => 'Repeat',
                        'times' => 4,
                        'skipLastRest' => true,
                        'steps' => [['step' => 'Work', 'what' => '100 m', 'details' => '1:40-1:20 /100 m']],
                    ],
                ],
            ],
            $this->call($this->asProgramOf(), 'session_get', ['id' => $swim])['garminWorkout'] ?? null,
        );
    }

    public function testHealthIsReadBetweenTwoDays(): void
    {
        $this->season();
        $dragos = $this->person('dragos')->id();
        $now = Timestamp::fromParts(0);
        $this->keep(
            new Wellness($dragos, Day::of(2026, 12, 1), new Readings(sleep: new Sleep(50.0)), $now),
            new Wellness($dragos, Day::of(2026, 12, 21), new Readings(sleep: new Sleep(80.0, 'GOOD', 450.0)), $now),
            new WeighIn($dragos, Day::of(2026, 12, 20), 89.1),
        );

        self::assertSame(
            [
                'from' => '2026-12-09',
                'until' => '2026-12-22',
                'days' => [[
                    'day' => '2026-12-21',
                    'sleep' => ['score' => 80, 'quality' => 'GOOD', 'minutes' => 450],
                ]],
                'weight' => [['day' => '2026-12-20', 'kg' => 89.1]],
            ],
            $this->call($this->asProgramOf(), 'health_list'),
        );
    }

    public function testGarminIsCopiedAndHowItWentIsTold(): void
    {
        $this->season();
        $client = $this->asProgramOf();
        $this->getContainerService(Account::class)->connect($this->person('dragos')->id(), new Login('a login'));

        self::assertSame(['weight' => ['copiedAt' => '2026-12-22 12:00']], $this->call($client, 'garmin_sync', [
            'part' => 'weight',
        ])['garmin'] ?? null);

        StandInGarmin::$trouble = Reason::Unreachable;
        self::assertEqualsCanonicalizing(
            [
                'wellness' => ['copiedAt' => 'never', 'trouble' => 'unreachable'],
                'weight' => ['copiedAt' => '2026-12-22 12:00', 'trouble' => 'unreachable'],
                'workouts' => ['copiedAt' => 'never', 'trouble' => 'unreachable'],
                'activities' => ['copiedAt' => 'never', 'trouble' => 'unreachable'],
            ],
            $this->call($client, 'garmin_sync')['garmin'] ?? null,
        );
    }
}
