<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Repeat;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Repeat\Nth;
use Lares\Tasks\Model\Repeat\NthWeekday;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psl\DateTime\Weekday;

#[CoversClass(NthWeekday::class)]
final class NthWeekdayTest extends TestCase
{
    /**
     * @return iterable<string, array{Nth, Weekday, string, string}>
     */
    public static function months(): iterable
    {
        yield 'the second Saturday, asked before it' => [Nth::Second, Weekday::Saturday, '2026-12-01', '2026-12-12'];
        yield 'the second Saturday, asked on it: next month' => [
            Nth::Second,
            Weekday::Saturday,
            '2026-12-12',
            '2027-01-09',
        ];
        yield 'the second Saturday, asked after it' => [Nth::Second, Weekday::Saturday, '2026-12-20', '2027-01-09'];
        yield 'the first Monday of a month that starts on one' => [
            Nth::First,
            Weekday::Monday,
            '2027-01-31',
            '2027-02-01',
        ];
        yield 'the first Sunday of a month that starts on a Monday' => [
            Nth::First,
            Weekday::Sunday,
            '2027-02-01',
            '2027-02-07',
        ];
        yield 'the third Wednesday' => [Nth::Third, Weekday::Wednesday, '2026-12-01', '2026-12-16'];
        yield 'the fourth Thursday' => [Nth::Fourth, Weekday::Thursday, '2026-12-01', '2026-12-24'];
        yield 'the fourth Saturday of a February with exactly four' => [
            Nth::Fourth,
            Weekday::Saturday,
            '2027-02-01',
            '2027-02-27',
        ];
        yield 'the last Saturday, in a month with five' => [Nth::Last, Weekday::Saturday, '2027-01-01', '2027-01-30'];
        yield 'the last Saturday, in a month with four' => [Nth::Last, Weekday::Saturday, '2027-02-01', '2027-02-27'];
        yield 'the last Thursday, which is the month\'s last day' => [
            Nth::Last,
            Weekday::Thursday,
            '2026-12-01',
            '2026-12-31',
        ];
        yield 'the last Thursday, asked on it: next month' => [
            Nth::Last,
            Weekday::Thursday,
            '2026-12-31',
            '2027-01-28',
        ];
    }

    #[DataProvider('months')]
    public function testItsFirstDayAfterAnother(Nth $nth, Weekday $weekday, string $asked, string $next): void
    {
        self::assertSame(
            $next,
            new NthWeekday($nth, $weekday)
                ->after(Day::fromString($asked))
                ->asString(),
        );
    }

    public function testItNamesItsDayAndCountsFromNone(): void
    {
        $rule = new NthWeekday(Nth::Second, Weekday::Saturday);

        self::assertSame($rule, $rule->from(Day::of(2026, 1, 1)));
        self::assertFalse($rule->countsFromCompletion());
    }
}
