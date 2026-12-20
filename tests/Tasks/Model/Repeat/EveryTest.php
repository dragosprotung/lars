<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Repeat;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Repeat\Every;
use Lares\Tasks\Model\Repeat\Unit;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Every::class)]
final class EveryTest extends TestCase
{
    /**
     * @return iterable<string, array{int<1, max>, Unit, string, string, string}>
     */
    public static function series(): iterable
    {
        yield 'every 5 days, asked on its start' => [5, Unit::Days, '2026-01-10', '2026-01-10', '2026-01-15'];
        yield 'every 5 days, asked the day before the next' => [
            5,
            Unit::Days,
            '2026-01-10',
            '2026-01-14',
            '2026-01-15',
        ];
        yield 'every 5 days, asked on the next' => [5, Unit::Days, '2026-01-10', '2026-01-15', '2026-01-20'];
        yield 'every 5 days, asked weeks later: the missed ones are left out' => [
            5,
            Unit::Days,
            '2026-01-10',
            '2026-02-13',
            '2026-02-14',
        ];
        yield 'every day' => [1, Unit::Days, '2026-12-31', '2026-12-31', '2027-01-01'];
        yield 'every 2 weeks stays on its weekday' => [2, Unit::Weeks, '2026-12-19', '2026-12-20', '2027-01-02'];
        yield 'every 2 weeks, asked a month later, keeps its own weeks' => [
            2,
            Unit::Weeks,
            '2026-12-19',
            '2027-01-20',
            '2027-01-30',
        ];
        yield 'every week across the night the clocks change' => [
            1,
            Unit::Weeks,
            '2026-03-28',
            '2026-03-28',
            '2026-04-04',
        ];
        yield 'every month from the 31st, into February' => [1, Unit::Months, '2026-01-31', '2026-01-31', '2026-02-28'];
        yield 'every month from the 31st, out of February: back on the 31st' => [
            1,
            Unit::Months,
            '2026-01-31',
            '2026-02-28',
            '2026-03-31',
        ];
        yield 'every month from the 31st, into a month of 30' => [
            1,
            Unit::Months,
            '2026-01-31',
            '2026-03-31',
            '2026-04-30',
        ];
        yield 'every 3 months' => [3, Unit::Months, '2026-01-15', '2026-01-15', '2026-04-15'];
        yield 'every 3 months, asked on the day before' => [3, Unit::Months, '2026-01-15', '2026-04-14', '2026-04-15'];
        yield 'every 3 months, asked two years later' => [3, Unit::Months, '2026-01-15', '2028-02-01', '2028-04-15'];
        yield 'every 24 months' => [24, Unit::Months, '2026-06-01', '2026-06-01', '2028-06-01'];
        yield 'every year' => [1, Unit::Years, '2026-05-09', '2026-05-09', '2027-05-09'];
        yield 'every year from the 29th of February' => [1, Unit::Years, '2028-02-29', '2028-02-29', '2029-02-28'];
        yield 'every year from the 29th of February, four years on' => [
            1,
            Unit::Years,
            '2028-02-29',
            '2031-03-01',
            '2032-02-29',
        ];
        yield 'every 2 years' => [2, Unit::Years, '2026-05-09', '2027-05-09', '2028-05-09'];
        yield 'asked before its start: the start itself' => [3, Unit::Months, '2026-06-01', '2026-01-01', '2026-06-01'];
    }

    /**
     * @param int<1, max> $count
     */
    #[DataProvider('series')]
    public function testItsFirstDayAfterAnother(
        int $count,
        Unit $unit,
        string $start,
        string $asked,
        string $next,
    ): void {
        self::assertSame(
            $next,
            new Every($count, $unit, Day::fromString($start))
                ->after(Day::fromString($asked))
                ->asString(),
        );
    }

    public function testCountingFromAnotherDayKeepsTheRestOfTheRule(): void
    {
        $rule = new Every(2, Unit::Months, Day::of(2026, 1, 31), fromCompletion: true)->from(Day::of(2026, 3, 10));

        self::assertSame('2026-05-10', $rule->after(Day::of(2026, 3, 10))->asString());
        self::assertTrue($rule->countsFromCompletion());
        self::assertFalse(new Every(2, Unit::Months, Day::of(2026, 1, 31))->countsFromCompletion());
    }
}
