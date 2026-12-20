<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Repeat;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Repeat\Weekdays;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psl\DateTime\Weekday;
use Psl\Exception\InvariantViolationException;

#[CoversClass(Weekdays::class)]
final class WeekdaysTest extends TestCase
{
    /**
     * @return iterable<string, array{list<Weekday>, string, string}>
     */
    public static function weeks(): iterable
    {
        yield 'on Saturdays, asked on a Friday' => [[Weekday::Saturday], '2026-12-18', '2026-12-19'];
        yield 'on Saturdays, asked on that Saturday: the next one' => [[Weekday::Saturday], '2026-12-19', '2026-12-26'];
        yield 'on Saturdays, asked on a Sunday' => [[Weekday::Saturday], '2026-12-20', '2026-12-26'];
        yield 'on Mondays and Thursdays, asked on a Monday' => [
            [Weekday::Thursday, Weekday::Monday],
            '2026-12-21',
            '2026-12-24',
        ];
        yield 'on Mondays and Thursdays, asked on a Thursday, over the year' => [
            [Weekday::Monday, Weekday::Thursday],
            '2026-12-31',
            '2027-01-04',
        ];
        yield 'every day of the week' => [Weekday::cases(), '2026-12-20', '2026-12-21'];
    }

    /**
     * @param list<Weekday> $weekdays
     */
    #[DataProvider('weeks')]
    public function testItsFirstDayAfterAnother(array $weekdays, string $asked, string $next): void
    {
        self::assertSame(
            $next,
            new Weekdays(...$weekdays)
                ->after(Day::fromString($asked))
                ->asString(),
        );
    }

    public function testTheDaysAreKeptOnceEachAndInTheWeeksOrder(): void
    {
        self::assertSame(
            [Weekday::Monday, Weekday::Saturday],
            new Weekdays(Weekday::Saturday, Weekday::Monday, Weekday::Saturday)->weekdays,
        );
    }

    public function testItNamesItsDaysAndCountsFromNone(): void
    {
        $rule = new Weekdays(Weekday::Saturday);

        self::assertSame($rule, $rule->from(Day::of(2026, 1, 1)));
        self::assertFalse($rule->countsFromCompletion());
    }

    public function testNoDayAtAllIsRefused(): void
    {
        $this->expectException(InvariantViolationException::class);

        new Weekdays();
    }
}
