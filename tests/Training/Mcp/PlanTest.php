<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Mcp;

use Lares\Training\Command\ChangeSeason\ChangeSeasonHandler;
use Lares\Training\Command\DivideIntoZones\DivideIntoZonesHandler;
use Lares\Training\Command\MeasureThreshold\MeasureThresholdHandler;
use Lares\Training\Command\NoteInLog\NoteInLogHandler;
use Lares\Training\Command\PlanBatches\PlanBatchesHandler;
use Lares\Training\Command\PlanWeeks\PlanWeeksHandler;
use Lares\Training\Command\RemoveRace\RemoveRaceHandler;
use Lares\Training\Command\SaveRace\SaveRaceHandler;
use Lares\Training\Command\StartSeason\StartSeasonHandler;
use Lares\Training\Mcp\BatchesSave;
use Lares\Training\Mcp\LogAdd;
use Lares\Training\Mcp\LogList;
use Lares\Training\Mcp\RaceAdd;
use Lares\Training\Mcp\RaceDrafting;
use Lares\Training\Mcp\RaceEdit;
use Lares\Training\Mcp\RaceRemove;
use Lares\Training\Mcp\SeasonDrafting;
use Lares\Training\Mcp\SeasonEdit;
use Lares\Training\Mcp\SeasonStart;
use Lares\Training\Mcp\ThresholdAdd;
use Lares\Training\Mcp\WeeksSave;
use Lares\Training\Mcp\ZonesSet;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Type;
use Psl\Vec;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

#[CoversClass(BatchesSave::class)]
#[CoversClass(ChangeSeasonHandler::class)]
#[CoversClass(DivideIntoZonesHandler::class)]
#[CoversClass(LogAdd::class)]
#[CoversClass(LogList::class)]
#[CoversClass(MeasureThresholdHandler::class)]
#[CoversClass(NoteInLogHandler::class)]
#[CoversClass(PlanBatchesHandler::class)]
#[CoversClass(PlanWeeksHandler::class)]
#[CoversClass(RaceAdd::class)]
#[CoversClass(RaceDrafting::class)]
#[CoversClass(RaceEdit::class)]
#[CoversClass(RaceRemove::class)]
#[CoversClass(RemoveRaceHandler::class)]
#[CoversClass(SaveRaceHandler::class)]
#[CoversClass(SeasonDrafting::class)]
#[CoversClass(SeasonEdit::class)]
#[CoversClass(SeasonStart::class)]
#[CoversClass(StartSeasonHandler::class)]
#[CoversClass(ThresholdAdd::class)]
#[CoversClass(WeeksSave::class)]
#[CoversClass(ZonesSet::class)]
final class PlanTest extends McpTestCase
{
    public function testASeasonBeginsAndItsFrameIsSet(): void
    {
        $client = $this->asProgramOf('oana');
        $this->call($client, 'season_start', ['name' => '2028', 'start' => '2027-10-04']);
        self::assertSame('There is a season "2028" already.', $this->refused($client, 'season_start', [
            'name' => '2028',
            'start' => '2027-10-04',
        ]));
        $race = $this->race($client);

        $this->call($client, 'season_edit', [
            'changes' => [
                'goals' => [['goal' => 'Finish', 'metric' => 'sub 5:00:00', 'race' => $race]],
                'constraints' => ['maxHoursPerWeek' => 12, 'fixedDays' => ['Tue: pool']],
                'phases' => [
                    ['name' => 'Base 1', 'start' => '2027-11-01', 'end' => '2027-12-26', 'split' => ['bike' => 60]],
                    ['name' => 'Prep', 'start' => '2027-10-04', 'end' => '2027-10-31', 'focus' => 'Strength'],
                ],
            ],
        ]);
        // What is not given stays, inside the constraints too.
        $answer = $this->call($client, 'season_edit', ['changes' => ['constraints' => ['notes' => ['No holidays']]]]);

        self::assertSame(
            [
                'season' => '2028',
                'start' => '2027-10-04',
                'end' => '2028-06-18',
                'goals' => [['goal' => 'Finish', 'metric' => 'sub 5:00:00', 'race' => $race]],
                'constraints' => [
                    'maxHoursPerWeek' => 12,
                    'fixedDays' => ['Tue: pool'],
                    'notes' => ['No holidays'],
                ],
                'phases' => [
                    ['name' => 'Prep', 'start' => '2027-10-04', 'end' => '2027-10-31', 'focus' => 'Strength'],
                    ['name' => 'Base 1', 'start' => '2027-11-01', 'end' => '2027-12-26', 'split' => ['bike' => 60]],
                ],
            ],
            $answer,
        );
        self::assertSame('"A" and "B" would lie on the same days. Nothing was changed.', $this->refused(
            $client,
            'season_edit',
            [
                'changes' => [
                    'phases' => [
                        ['name' => 'A', 'start' => '2027-10-04', 'end' => '2027-10-31'],
                        ['name' => 'B', 'start' => '2027-10-31', 'end' => '2027-11-07'],
                    ],
                ],
            ],
        ));
    }

    public function testAWeekIsChangedAndTheOthersStay(): void
    {
        $this->season();
        $client = $this->asProgramOf();

        $this->call($client, 'weeks_save', [
            'weeks' => [
                ['start' => '2026-12-28', 'type' => 'test', 'hours' => 8],
                ['start' => '2026-12-21', 'hours' => 11],
            ],
        ]);
        self::assertSame(
            [
                ['2026-12-21', 'load', 11, 'Away'],
                ['2026-12-28', 'test', 8,  null],
            ],
            $this->weeks($client),
        );
        self::assertSame('A week starts on a Monday, and 2026-12-29 is none. Nothing was changed.', $this->refused(
            $client,
            'weeks_save',
            [
                'weeks' => [
                    ['start' => '2026-12-29', 'type' => 'load', 'hours' => 8],
                ],
            ],
        ));
        self::assertSame('No week of the season starts on 2027-01-04.', $this->refused(
            $client,
            'weeks_save',
            ['remove' => ['2027-01-04']],
        ));

        $this->call($client, 'weeks_save', ['remove' => ['2026-12-28']]);
        self::assertSame([['2026-12-21', 'load', 11, 'Away']], $this->weeks($client));
    }

    public function testBatchesAreKnownByTheirNames(): void
    {
        $this->season();
        $client = $this->asProgramOf();

        // The first gets shorter and the second takes its last week, which only fits when both change at once.
        $answer = $this->call($client, 'batches_save', [
            'batches' => [
                ['name' => 'Batch 2', 'start' => '2026-12-28', 'end' => '2027-01-24'],
                ['name' => 'batch 1', 'end' => '2026-12-27', 'status' => 'done', 'revised' => '2026-12-20'],
            ],
        ]);
        $first = [
            'name' => 'Batch 1',
            'start' => '2026-12-07',
            'end' => '2026-12-27',
            'status' => 'done',
            'revised' => '2026-12-20',
        ];
        $second = ['name' => 'Batch 2', 'start' => '2026-12-28', 'end' => '2027-01-24', 'status' => 'draft'];
        self::assertSame([$first, $second], $answer['batches'] ?? null);

        self::assertSame('There is a batch "Batch 1" already.', $this->refused($client, 'batches_save', [
            'batches' => [['name' => 'Batch 2', 'newName' => 'batch 1']],
        ]));
        $answer = $this->call($client, 'batches_save', [
            'batches' => [['name' => 'Batch 2', 'newName' => 'Base 1']],
            'remove' => ['Batch 1'],
        ]);
        self::assertSame([['name' => 'Base 1', ...self::without($second, 'name')]], $answer['batches'] ?? null);
    }

    public function testARaceIsAddedChangedAndTakenAway(): void
    {
        $this->season();
        $client = $this->asProgramOf();
        $race = $this->race($client);
        $this->call($client, 'season_edit', ['changes' => ['goals' => [['goal' => 'Finish', 'race' => $race]]]]);

        $answer = $this->call($client, 'race_edit', [
            'id' => $race,
            'changes' => [
                'signedUp' => true,
                'goalTime' => null,
                'garminEvent' => 'abc',
            ],
        ]);
        self::assertSame(
            [
                'id' => $race,
                'name' => 'Hamburg',
                'day' => '2028-06-18',
                'sport' => 'tri',
                'priority' => 'A',
                'distance' => '70.3',
                'start' => '08:30',
                'course' => [
                    ['sport' => 'swim', 'km' => 1.9],
                    ['transition' => 'T1', 'time' => '4:30'],
                    ['sport' => 'bike', 'km' => 90],
                ],
                'garminEvent' => 'abc',
                'confirmed' => true,
                'signedUp' => true,
            ],
            $answer,
        );

        self::assertSame('The race with that id is "Hamburg", not "Berlin": nothing was taken away.', $this->refused(
            $client,
            'race_remove',
            ['id' => $race, 'name' => 'Berlin'],
        ));
        $this->call($client, 'race_remove', ['id' => $race, 'name' => 'Hamburg']);
        $season = $this->call($client, 'season_get');
        self::assertCount(1, self::rows($season, 'races'));
        self::assertSame([['goal' => 'Finish']], $season['goals'] ?? null);
    }

    public function testWhatIsWrongWithARaceIsSaid(): void
    {
        $this->season();
        $client = $this->asProgramOf();
        $race = ['name' => 'Berlin', 'day' => '2027-09-26', 'sport' => 'run', 'priority' => 'A'];

        self::assertSame('goalTime is written as 2:30, or as 5:00:00 with hours.', $this->refused(
            $client,
            'race_add',
            ['race' => [...$race, 'goalTime' => '3h']],
        ));
        self::assertSame('course 1: sport and km make a leg, transition and time make a transition: it is one of them.', $this->refused(
            $client,
            'race_add',
            ['race' => [...$race, 'course' => [['km' => 42.2]]]],
        ));
        self::assertSame('day is needed.', $this->refused($client, 'race_add', ['race' => ['name' => 'Berlin']]));
    }

    public function testTheLogIsAddedToAndReadByDays(): void
    {
        $this->season();
        $client = $this->asProgramOf();
        $this->call($client, 'log_add', ['note' => 'An early one', 'day' => '2026-11-01']);
        $this->call($client, 'log_add', ['note' => 'Reviewed']);

        self::assertSame(
            [['day' => '2026-12-22', 'note' => 'Reviewed']],
            $this->call($client, 'log_list')['entries'] ?? null,
        );
        self::assertCount(2, self::rows($this->call($client, 'log_list', ['from' => '2026-11-01']), 'entries'));
        $season = $this->call($client, 'season_get', ['log' => 1]);
        self::assertSame([['day' => '2026-12-22', 'note' => 'Reviewed']], $season['log'] ?? null);
        self::assertSame(2, $season['logEntries'] ?? null);
        self::assertSame('note is needed.', $this->refused($client, 'log_add', ['note' => ' ']));
    }

    public function testThresholdsAndZonesAreKept(): void
    {
        $this->season();
        $client = $this->asProgramOf();
        $this->call($client, 'threshold_add', ['metric' => 'bikeFtp', 'value' => 270, 'day' => '2026-11-01']);
        $this->call($client, 'threshold_add', ['metric' => 'bikeftp', 'value' => 276, 'how' => 'Ramp test']);
        $this->call($client, 'zones_set', ['zones' => ['bike' => [['zone' => 'Z1', 'max' => 152]]]]);
        $answer = $this->call($client, 'zones_set', ['zones' => ['run' => [['zone' => 'Z1', 'min' => 330]]]]);

        self::assertSame(
            [
                ['metric' => 'bikeFtp', 'value' => 270, 'day' => '2026-11-01', 'holds' => false],
                ['metric' => 'bikeFtp', 'value' => 276, 'day' => '2026-12-22', 'how' => 'Ramp test', 'holds' => true],
            ],
            $answer['thresholds'] ?? null,
        );
        self::assertSame(
            [
                'swim' => [],
                'bike' => [['zone' => 'Z1', 'max' => 152]],
                'run' => [['zone' => 'Z1', 'min' => 330]],
                'heartRateBike' => [],
                'heartRateRun' => [],
            ],
            $answer['zones'] ?? null,
        );
        self::assertSame('The zone "Z1" has neither a lower nor an upper bound. Nothing was changed.', $this->refused(
            $client,
            'zones_set',
            ['zones' => ['bike' => [['zone' => 'Z1']]]],
        ));
    }

    // A half distance in Hamburg, in June 2028.
    private function race(KernelBrowser $client): string
    {
        return Type\string()->coerce($this->call($client, 'race_add', [
            'race' => [
                'name' => 'Hamburg',
                'day' => '2028-06-18',
                'sport' => 'tri',
                'priority' => 'A',
                'distance' => '70.3',
                'start' => '08:30',
                'goalTime' => '5:00:00',
                'course' => [
                    ['sport' => 'swim', 'km' => 1.9],
                    ['transition' => 'T1', 'time' => '4:30'],
                    ['sport' => 'bike', 'km' => 90],
                ],
            ],
        ])['id'] ?? '');
    }

    /**
     * @return list<list<mixed>>
     */
    private function weeks(KernelBrowser $client): array
    {
        return Vec\map(self::rows($this->call($client, 'season_get'), 'weeks'), static fn(array $week): array => [
            $week['start'],
            $week['type'],
            $week['hours'],
            $week['focus'] ?? null,
        ]);
    }
}
