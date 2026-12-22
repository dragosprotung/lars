<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Model;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Model\Impossible;
use Lares\Training\Model\Season;
use Lares\Training\Model\Season\Batch;
use Lares\Training\Model\Season\Phase;
use Lares\Training\Model\Season\Span;
use Lares\Training\Model\Season\Week;
use Lares\Training\Model\Season\Week\Type;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Psl\Vec;

#[CoversClass(Season::class)]
#[CoversClass(Span::class)]
#[CoversClass(Week::class)]
final class SeasonTest extends TestCase
{
    public function testItsPhasesAreKeptInTheOrderOfTheirDays(): void
    {
        $season = self::season();
        $season->planPhases([
            new Phase('Base 1', self::span('2026-12-07', '2027-01-31')),
            new Phase('Prep', self::span('2026-11-16', '2026-12-06')),
        ]);

        self::assertSame(
            ['Prep', 'Base 1'],
            Vec\map($season->phases(), static fn(Phase $phase): string => $phase->name),
        );
    }

    public function testTwoPhasesDoNotShareADay(): void
    {
        $this->expectExceptionObject(Impossible::atTheSameTime('Prep', 'Base 1'));

        self::season()
            ->planPhases([
                new Phase('Prep', self::span('2026-11-16', '2026-12-07')),
                new Phase('Base 1', self::span('2026-12-07', '2027-01-31')),
            ]);
    }

    public function testTwoBatchesDoNotShareADay(): void
    {
        $this->expectExceptionObject(Impossible::atTheSameTime('Batch 1', 'Batch 2'));

        self::season()
            ->planBatches([
                new Batch('Batch 2', self::span('2026-12-28', '2027-01-24')),
                new Batch('Batch 1', self::span('2026-12-07', '2027-01-03')),
            ]);
    }

    public function testAPlanThatIsRefusedLeavesTheOneThereWas(): void
    {
        $season = self::season();
        $season->planWeeks([self::week('2026-12-14')]);

        try {
            $season->planWeeks([self::week('2026-12-21'), self::week('2026-12-21')]);
            self::fail('A week had two targets.');
        } catch (Impossible) {
            self::assertEquals([self::week('2026-12-14')], $season->weeks());
        }
    }

    public function testAWeekStartsOnAMonday(): void
    {
        $this->expectExceptionObject(Impossible::weekNotFromMonday(Day::of(2026, 12, 22)));

        self::week('2026-12-22');
    }

    public function testItDoesNotEndBeforeItStarts(): void
    {
        $this->expectException(Impossible::class);

        self::season()->last(Day::of(2026, 11, 16), Day::of(2026, 11, 15));
    }

    #[TestWith(['2026-12-06', false])]
    #[TestWith(['2026-12-07', true])]
    #[TestWith(['2027-01-03', true])]
    #[TestWith(['2027-01-04', false])]
    public function testASpanHasBothItsEnds(string $day, bool $within): void
    {
        self::assertSame($within, self::span('2026-12-07', '2027-01-03')->contains(Day::fromString($day)));
    }

    private static function season(): Season
    {
        return new Season(Season\Id::generate(), Person\Id::generate(), '2027');
    }

    private static function week(string $start): Week
    {
        return new Week(Day::fromString($start), Type::Load, 11.0);
    }

    private static function span(string $start, string $end): Span
    {
        return new Span(Day::fromString($start), Day::fromString($end));
    }
}
