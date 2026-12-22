<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Model\Overview;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Overview;
use Lares\Training\Model\Overview\Entry;
use Lares\Training\Model\Overview\Totals;
use Lares\Training\Model\Overview\Week;
use Lares\Training\Model\Race\Priority;
use Lares\Training\Model\Season\Batch;
use Lares\Training\Model\Season\Phase;
use Lares\Training\Model\Season\Span;
use Lares\Training\Model\Season\Week as Target;
use Lares\Training\Model\Season\Week\Type;
use Lares\Training\Model\Sport;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Vec;

#[CoversClass(Overview::class)]
#[CoversClass(Totals::class)]
#[CoversClass(Week::class)]
final class SeasonTest extends OverviewTestCase
{
    public function testActivitiesOutsideTheSeasonAreLeftOut(): void
    {
        $this->season->last(Day::of(2026, 12, 1), Day::of(2026, 12, 20));

        self::assertSame(
            ['From Garmin extra 30'],
            self::listed($this->overview([], [
                $this->activity('2026-11-30', '07:00', 10.0),
                $this->activity('2026-12-20', '07:00', 30.0),
                $this->activity('2026-12-21', '07:00', 50.0),
            ])),
        );
    }

    public function testTheWeeksRunFromTheFirstSessionToTheLastRace(): void
    {
        $overview = $this->overview([
            $this->session('2026-12-16', 'First'),
            $this->session('2027-01-20', 'After the race'),
        ], races: [$this->race('2027-01-05', Priority::A)]);

        self::assertSame('2026-12-16', $overview->start?->asString());
        self::assertSame('2027-01-05', $overview->end?->asString());
        self::assertSame(
            ['2026-12-14', '2026-12-21', '2026-12-28', '2027-01-04'],
            Vec\map($overview->weeks, static fn(Week $week): string => $week->start->asString()),
        );
    }

    public function testAWeekKnowsItsTargetItsPlaceInTheBatchAndWhatItComesTo(): void
    {
        $this->season->last(Day::of(2026, 11, 16), Day::of(2027, 1, 31));
        $this->season->planWeeks([new Target(Day::of(2026, 12, 21), Type::Load, 11.0)]);
        $this->season->planBatches([
            new Batch('Batch 1', new Span(Day::of(2026, 12, 7), Day::of(2027, 1, 3))),
        ]);

        $overview = $this->overview([
            $this->session('2026-12-20', 'The week before'),
            $this->session('2026-12-21', 'Swim'),
            $this->session('2026-12-27', 'Run', Sport::Run),
        ], [
            $this->activity('2026-12-21', '07:00', 45.5),
            $this->activity('2026-12-22', '07:00', 20.0, Sport::Bike),
        ]);
        $week = $overview->weekOf(Day::of(2026, 12, 27));

        self::assertSame(11.0, $week?->target?->hours);
        self::assertSame([3, 4], [$week->placeInBatch(), $week->lengthOfBatch()]);
        self::assertSame(120.0, $week->totals->planned);
        self::assertSame(65.5, $week->totals->done);
        self::assertSame(['swim' => 45.5, 'bike' => 20.0], $week->totals->minutes);
        self::assertNull($overview->weekOf(Day::of(2027, 1, 4))?->placeInBatch());
        self::assertNull($overview->weekOf(Day::of(2027, 2, 1)));
    }

    public function testASessionOfTodayIsDueOnlyOnceItIsDone(): void
    {
        $sessions = [
            $this->session('2026-12-21', 'Yesterday'),
            $this->session('2026-12-22', 'Swim'),
            $this->session('2026-12-22', 'Run', Sport::Run),
            $this->session('2026-12-23', 'Tomorrow'),
        ];
        $overview = $this->overview($sessions, [$this->activity('2026-12-22', '07:00', 30.0)]);

        self::assertSame(
            ['Yesterday', 'Swim'],
            Vec\map($overview->due(), static fn(Entry $entry): string => $entry->title),
        );
        self::assertSame(180.0, $overview->toDate()->planned);
        self::assertSame(30.0, $overview->toDate()->done);
    }

    public function testTheNextRaceMayBeToday(): void
    {
        $overview = $this->overview([], races: [
            $this->race('2027-07-17', Priority::A),
            $this->race('2026-12-22', Priority::B),
            $this->race('2026-12-21', Priority::A),
        ]);

        self::assertSame('2026-12-22', $overview->nextRace()?->event()->day->asString());
        self::assertSame('2027-07-17', $overview->nextRace(Priority::A)?->event()->day->asString());
        self::assertNull($overview->nextRace(Priority::C));
    }

    public function testThePhaseOfADay(): void
    {
        $this->season->planPhases([new Phase('Base 1', new Span(Day::of(2026, 12, 7), Day::of(2027, 1, 31)))]);
        $overview = $this->overview([]);

        self::assertSame('Base 1', $overview->phaseOn(Day::of(2027, 1, 31))?->name);
        self::assertNull($overview->phaseOn(Day::of(2027, 2, 1)));
    }

    public function testASeasonWithNothingInItHasNoWeeks(): void
    {
        $overview = $this->overview([]);

        self::assertNull($overview->start);
        self::assertSame([], $overview->weeks);
    }
}
