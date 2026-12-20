<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Model\Calendar;

use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psl\DateTime\DateTime;
use Psl\DateTime\Timezone;

#[CoversClass(Day::class)]
final class DayInTheHouseTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function moments(): iterable
    {
        yield 'late in the evening in winter, which UTC already calls tomorrow' => [
            '2026-12-20T23:30:00Z',
            '2026-12-21',
        ];
        yield 'just before midnight in the house in winter' => ['2026-12-20T22:59:59Z', '2026-12-20'];
        yield 'just before midnight in the house in summer' => ['2026-07-01T21:59:59Z', '2026-07-01'];
        yield 'midnight in the house in summer' => ['2026-07-01T22:00:00Z', '2026-07-02'];
    }

    #[DataProvider('moments')]
    public function testTheDayOfAMomentIsTheOneTheHouseIsIn(string $moment, string $day): void
    {
        self::assertSame(
            $day,
            Day::containing(
                DateTime::parse($moment, "yyyy-MM-dd'T'HH:mm:ssX", Timezone::UTC)->getTimestamp(),
            )->asString(),
        );
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function clockTimes(): iterable
    {
        yield 'in winter the house is an hour ahead of UTC' => ['2026-12-20', '18:00', '2026-12-20T17:00:00Z'];
        yield 'in summer two' => ['2026-07-01', '18:00', '2026-07-01T16:00:00Z'];
        yield 'a time the clocks skip is taken an hour later' => ['2026-03-29', '02:30', '2026-03-29T01:30:00Z'];
        yield 'the hour after the skipped one' => ['2026-03-29', '03:30', '2026-03-29T01:30:00Z'];
        yield 'the morning after the clocks went back' => ['2026-10-25', '09:00', '2026-10-25T08:00:00Z'];
    }

    #[DataProvider('clockTimes')]
    public function testATimeOnADayIsTheMomentTheHousesClocksShowIt(string $day, string $time, string $moment): void
    {
        self::assertSame(
            DateTime::parse($moment, "yyyy-MM-dd'T'HH:mm:ssX", Timezone::UTC)->getTimestamp()->getSeconds(),
            Day::fromString($day)->at(ClockTime::fromString($time))->getSeconds(),
        );
    }
}
