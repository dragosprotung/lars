<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Model\Calendar;

use Lares\Core\Model\Calendar\Day;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psl\DateTime\Exception\UnexpectedValueException;
use Psl\DateTime\Weekday;

#[CoversClass(Day::class)]
final class DayTest extends TestCase
{
    public function testItIsWrittenAndReadSoThatItSortsAsTheDaysDo(): void
    {
        self::assertSame('2026-03-07', Day::of(2026, 3, 7)->asString());
        self::assertSame('2026-03-07', Day::fromString('2026-03-07')->asString());
        self::assertTrue(Day::of(2026, 3, 7)->isBefore(Day::of(2026, 10, 1)));
        self::assertTrue(Day::of(2027, 1, 1)->isAfter(Day::of(2026, 12, 31)));
        self::assertTrue(Day::of(2026, 3, 7)->equals(Day::fromString('2026-03-07')));
    }

    public function testTheMondayOfAWeekIsTheSameFromMondayToSunday(): void
    {
        self::assertSame('2026-12-28', Day::of(2026, 12, 28)->monday()->asString());
        self::assertSame('2026-12-28', Day::of(2027, 1, 3)->monday()->asString());
        self::assertSame('2027-01-04', Day::of(2027, 1, 4)->monday()->asString());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function noSuchDays(): iterable
    {
        yield 'the 30th of February' => ['2026-02-30'];
        yield 'the 29th of February in a year without one' => ['2026-02-29'];
        yield 'a 13th month' => ['2026-13-01'];
        yield 'a day zero' => ['2026-01-00'];
        yield 'another way of writing' => ['07.03.2026'];
        yield 'a day with a time' => ['2026-03-07 10:00'];
    }

    #[DataProvider('noSuchDays')]
    public function testADayTheCalendarDoesNotHaveIsRefused(string $day): void
    {
        $this->expectException(UnexpectedValueException::class);

        Day::fromString($day);
    }

    public function testADayAMonthDoesNotHaveIsItsLastOne(): void
    {
        self::assertSame('2026-02-28', Day::inMonth(2026, 2, 31)->asString());
        self::assertSame('2028-02-29', Day::inMonth(2028, 2, 31)->asString());
        self::assertSame('2026-04-30', Day::inMonth(2026, 4, 31)->asString());
        self::assertSame('2026-04-15', Day::inMonth(2026, 4, 15)->asString());
    }

    public function testDaysAreCountedAcrossMonthsYearsAndTheNightsTheClocksChange(): void
    {
        self::assertSame('2027-01-01', Day::of(2026, 12, 31)->plusDays(1)->asString());
        self::assertSame('2026-02-28', Day::of(2026, 3, 1)->plusDays(-1)->asString());
        self::assertSame('2026-03-30', Day::of(2026, 3, 28)->plusDays(2)->asString());
        self::assertSame(2, Day::of(2026, 3, 28)->daysUntil(Day::of(2026, 3, 30)));
        self::assertSame(2, Day::of(2026, 10, 24)->daysUntil(Day::of(2026, 10, 26)));
        self::assertSame(-365, Day::of(2027, 1, 1)->daysUntil(Day::of(2026, 1, 1)));
        self::assertSame(0, Day::of(2026, 1, 1)->daysUntil(Day::of(2026, 1, 1)));
    }

    public function testMonthsOnIsTheSameDayOrTheLastOfAShorterMonth(): void
    {
        self::assertSame('2026-02-28', Day::of(2026, 1, 31)->plusMonths(1)->asString());
        self::assertSame('2026-03-31', Day::of(2026, 1, 31)->plusMonths(2)->asString());
        self::assertSame('2027-02-28', Day::of(2028, 2, 29)->plusMonths(-12)->asString());
        self::assertSame('2027-01-15', Day::of(2026, 11, 15)->plusMonths(2)->asString());
    }

    public function testItKnowsItsWeekday(): void
    {
        self::assertSame(Weekday::Sunday, Day::of(2026, 12, 20)->weekday());
        self::assertSame(Weekday::Monday, Day::of(2026, 12, 21)->weekday());
    }

    public function testTheLaterOfTwoDays(): void
    {
        $earlier = Day::of(2026, 5, 1);
        $later = Day::of(2026, 5, 2);

        self::assertSame($later, Day::later($earlier, $later));
        self::assertSame($later, Day::later($later, $earlier));
    }
}
