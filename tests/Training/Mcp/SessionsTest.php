<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Mcp;

use Lares\Training\Command\RemoveSessions\RemoveSessionsHandler;
use Lares\Training\Command\SaveSessions\SaveSessionsHandler;
use Lares\Training\Infrastructure\Repository\Sessions;
use Lares\Training\Mcp\Drafting;
use Lares\Training\Mcp\Given;
use Lares\Training\Mcp\SessionsRemove;
use Lares\Training\Mcp\SessionsSave;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Type;
use Psl\Vec;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

#[CoversClass(Drafting::class)]
#[CoversClass(Given::class)]
#[CoversClass(RemoveSessionsHandler::class)]
#[CoversClass(SaveSessionsHandler::class)]
#[CoversClass(Sessions::class)]
#[CoversClass(SessionsRemove::class)]
#[CoversClass(SessionsSave::class)]
final class SessionsTest extends McpTestCase
{
    public function testAWeekIsPlannedInOneGo(): void
    {
        $swim = $this->season()->id()->asString();
        $client = $this->asProgramOf();

        $answer = $this->call($client, 'sessions_save', [
            'sessions' => [
                ['id' => $swim, 'day' => '2026-12-23', 'notes' => null, 'planned' => ['minutes' => 45]],
                [
                    'day' => '2026-12-23',
                    'sport' => 'strength',
                    'title' => 'Strength A',
                    'planned' => ['minutes' => 45],
                    'workout' => ['garmin' => 1_790_535_884],
                    'place' => 1,
                ],
            ],
        ]);

        self::assertSame(2, $answer['saved'] ?? null);
        // The day the swim left is told too, and it is empty.
        self::assertSame(
            [
                ['2026-12-23', 1, 'Strength A'],
                ['2026-12-23', 2, 'Easy run'],
                ['2026-12-23', 3, 'Plan 13'],
            ],
            Vec\map(self::rows($answer, 'sessions'), static fn(array $one): array => [
                $one['day'],
                $one['place'],
                $one['title'],
            ]),
        );
        $moved = $this->session($client, $swim);
        self::assertSame(['minutes' => 45], $moved['planned'] ?? null);
        self::assertSame(['garmin' => 1], $moved['workout'] ?? null);
        self::assertArrayNotHasKey('notes', $moved);
    }

    public function testOneThatCanNotBeLeavesAllAsTheyWere(): void
    {
        $swim = $this->season()->id()->asString();
        $client = $this->asProgramOf();
        $change = ['id' => $swim, 'title' => 'Changed'];

        foreach ([
            'sessions 2: day is needed.' => ['sport' => 'run'],
            'sessions 2: sport is one of swim, bike, run, strength, mobility, other.' => ['day' => '2026-12-24'],
            'A session is done by a workout in Garmin or by one in Zwift, never by both.' => [
                'day' => '2026-12-24',
                'sport' => 'bike',
                'workout' => ['garmin' => 1, 'zwift' => 'Z2 Steady'],
            ],
            'A session on 2026-12-24 would be done and skipped at once. Nothing was changed.' => [
                'day' => '2026-12-24',
                'sport' => 'bike',
                'skipped' => true,
                'doneByHand' => ['minutes' => 60],
            ],
            'A session is named twice: each is given once, with everything that changes.' => $change,
        ] as $refusal => $second) {
            self::assertSame($refusal, $this->refused($client, 'sessions_save', ['sessions' => [$change, $second]]));
        }

        self::assertSame('Plan 13', $this->session($client, $swim)['title'] ?? null);
    }

    public function testWhatIsSaidByHandIsTakenBackAgain(): void
    {
        $swim = $this->season()->id()->asString();
        $client = $this->asProgramOf();
        $say = function (array $what) use ($client, $swim): array {
            $this->call($client, 'sessions_save', ['sessions' => [['id' => $swim, ...$what]]]);

            return self::only($this->session($client, $swim), 'status', 'doneByHand', 'skipped');
        };

        self::assertSame(['status' => 'skipped', 'skipped' => true], $say(['skipped' => true]));
        // Another change leaves it as it is.
        self::assertSame(['status' => 'skipped', 'skipped' => true], $say(['title' => 'Swim']));
        self::assertSame(
            ['status' => 'done', 'doneByHand' => ['minutes' => 50, 'activity' => self::RIDE]],
            $say(['doneByHand' => ['minutes' => 50, 'activity' => self::RIDE]]),
        );
        self::assertSame(['status' => 'skipped', 'skipped' => true], $say(['skipped' => true]));
        self::assertSame(['status' => 'missed'], $say(['skipped' => false]));
        $say(['doneByHand' => ['minutes' => 50]]);
        self::assertSame(['status' => 'missed'], $say(['doneByHand' => null]));
    }

    public function testASessionWithoutItsWorkoutIsADraftAgain(): void
    {
        $swim = $this->season()->id()->asString();
        $client = $this->asProgramOf();
        $this->call($client, 'sessions_save', ['sessions' => [['id' => $swim, 'workout' => null]]]);

        self::assertTrue($this->session($client, $swim)['draft'] ?? null);
    }

    public function testSessionsAreTakenAwayOnlyByTheirIdDayAndTitle(): void
    {
        $swim = $this->season()->id()->asString();
        $client = $this->asProgramOf();
        $ride = Type\string()->coerce(self::rows($this->call($client, 'sessions_list', [
            'sport' => 'bike',
        ]), 'sessions')[0]['id'] ?? '');
        $named = ['id' => $swim, 'day' => '2026-12-21', 'title' => 'plan 13'];

        self::assertSame('The session with the id '
        . $ride
        . ' is "" on 2026-12-22: nothing was taken away.', $this->refused($client, 'sessions_remove', [
            'sessions' => [$named, ['id' => $ride, 'day' => '2026-12-23', 'title' => '']],
        ]));
        self::assertSame('Plan 13', $this->session($client, $swim)['title'] ?? null);

        $this->call($client, 'sessions_remove', [
            'sessions' => [$named, ['id' => $ride, 'day' => '2026-12-22', 'title' => '']],
        ]);
        self::assertSame(
            ['Morning run', 'Easy run'],
            Vec\map(
                self::rows($this->call($client, 'sessions_list'), 'sessions'),
                static fn(array $one): mixed => $one['title'],
            ),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function session(KernelBrowser $client, string $id): array
    {
        return $this->call($client, 'session_get', ['id' => $id]);
    }
}
