<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Repeat;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Repeat\DayOfMonth;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(DayOfMonth::class)]
final class DayOfMonthTest extends TestCase
{
    /**
     * @return iterable<string, array{int<1, 31>, string, string}>
     */
    public static function months(): iterable
    {
        yield 'the 15th, asked before it' => [15, '2026-12-01', '2026-12-15'];
        yield 'the 15th, asked on it: next month' => [15, '2026-12-15', '2027-01-15'];
        yield 'the 15th, asked after it' => [15, '2026-12-20', '2027-01-15'];
        yield 'the 31st in a month of 30 is the 30th' => [31, '2026-11-01', '2026-11-30'];
        yield 'the 31st, asked on the 30th of a month of 30: next month\'s 31st' => [31, '2026-11-30', '2026-12-31'];
        yield 'the 31st in February' => [31, '2027-01-31', '2027-02-28'];
        yield 'the 31st in a February with 29' => [31, '2028-01-31', '2028-02-29'];
        yield 'the 30th, asked on the last of February: back on the 30th in March' => [30, '2027-02-28', '2027-03-30'];
        yield 'the 1st' => [1, '2026-12-01', '2027-01-01'];
    }

    /**
     * @param int<1, 31> $day
     */
    #[DataProvider('months')]
    public function testItsFirstDayAfterAnother(int $day, string $asked, string $next): void
    {
        self::assertSame(
            $next,
            new DayOfMonth($day)
                ->after(Day::fromString($asked))
                ->asString(),
        );
    }

    public function testItNamesItsDayAndCountsFromNone(): void
    {
        $rule = new DayOfMonth(15);

        self::assertSame($rule, $rule->from(Day::of(2026, 1, 1)));
        self::assertFalse($rule->countsFromCompletion());
    }
}
