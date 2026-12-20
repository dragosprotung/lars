<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Repeat;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Repeat\Yearly;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psl\DateTime\Exception\UnexpectedValueException;

#[CoversClass(Yearly::class)]
final class YearlyTest extends TestCase
{
    /**
     * @return iterable<string, array{int, int, string, string}>
     */
    public static function years(): iterable
    {
        yield 'on 09.05, asked before it' => [5, 9, '2026-01-01', '2026-05-09'];
        yield 'on 09.05, asked on it: next year' => [5, 9, '2026-05-09', '2027-05-09'];
        yield 'on 09.05, asked after it' => [5, 9, '2026-12-20', '2027-05-09'];
        yield 'on 29.02, in a year without one' => [2, 29, '2026-12-20', '2027-02-28'];
        yield 'on 29.02, asked on the 28th of a year without one' => [2, 29, '2027-02-28', '2028-02-29'];
        yield 'on 29.02, asked on it' => [2, 29, '2028-02-29', '2029-02-28'];
        yield 'on 31.12' => [12, 31, '2026-12-30', '2026-12-31'];
    }

    #[DataProvider('years')]
    public function testItsFirstDayAfterAnother(int $month, int $day, string $asked, string $next): void
    {
        self::assertSame(
            $next,
            new Yearly($month, $day)
                ->after(Day::fromString($asked))
                ->asString(),
        );
    }

    public function testItNamesItsDateAndCountsFromNone(): void
    {
        $rule = new Yearly(5, 9);

        self::assertSame($rule, $rule->from(Day::of(2026, 1, 1)));
        self::assertFalse($rule->countsFromCompletion());
    }

    public function testADateNoYearHasIsRefused(): void
    {
        $this->expectException(UnexpectedValueException::class);

        new Yearly(2, 30);
    }
}
