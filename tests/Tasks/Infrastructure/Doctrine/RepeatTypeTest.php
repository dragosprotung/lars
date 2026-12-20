<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Infrastructure\Doctrine;

use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Types\ConversionException;
use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Infrastructure\Doctrine\RepeatType;
use Lares\Tasks\Model\Repeat;
use Lares\Tasks\Model\Repeat\DayOfMonth;
use Lares\Tasks\Model\Repeat\Every;
use Lares\Tasks\Model\Repeat\Nth;
use Lares\Tasks\Model\Repeat\NthWeekday;
use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Repeat\Weekdays;
use Lares\Tasks\Model\Repeat\Yearly;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psl\DateTime\Weekday;

#[CoversClass(RepeatType::class)]
final class RepeatTypeTest extends TestCase
{
    /**
     * @return iterable<string, array{Repeat, string}>
     */
    public static function rules(): iterable
    {
        yield 'every 2 months from completion' => [
            new Every(2, Unit::Months, Day::of(2027, 1, 31), fromCompletion: true),
            '{"kind":"every","count":2,"unit":"months","start":"2027-01-31","fromCompletion":true}',
        ];
        yield 'every day' => [
            new Every(1, Unit::Days, Day::of(2026, 12, 1)),
            '{"kind":"every","count":1,"unit":"days","start":"2026-12-01","fromCompletion":false}',
        ];
        yield 'on Mondays and Saturdays' => [
            new Weekdays(Weekday::Saturday, Weekday::Monday),
            '{"kind":"weekdays","weekdays":[1,6]}',
        ];
        yield 'the last Friday' => [
            new NthWeekday(Nth::Last, Weekday::Friday),
            '{"kind":"nth-weekday","nth":"last","weekday":5}',
        ];
        yield 'the 31st' => [new DayOfMonth(31), '{"kind":"day-of-month","day":31}'];
        yield 'yearly on 29.02' => [new Yearly(2, 29), '{"kind":"yearly","month":2,"day":29}'];
    }

    #[DataProvider('rules')]
    public function testARuleIsWrittenAsJsonAndReadBackTheSame(Repeat $rule, string $json): void
    {
        $type = new RepeatType();
        $platform = new SQLitePlatform();

        self::assertSame($json, $type->convertToDatabaseValue($rule, $platform));
        self::assertEquals($rule, $type->convertToPHPValue($json, $platform));
    }

    public function testNoRuleIsNothing(): void
    {
        $type = new RepeatType();

        self::assertNull($type->convertToDatabaseValue(null, new SQLitePlatform()));
        self::assertNull($type->convertToPHPValue(null, new SQLitePlatform()));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function nonsense(): iterable
    {
        yield 'not JSON' => ['every week'];
        yield 'no kind' => ['{"count":2}'];
        yield 'a kind that does not exist' => ['{"kind":"hourly"}'];
        yield 'every zero days' => [
            '{"kind":"every","count":0,"unit":"days","start":"2026-12-01","fromCompletion":false}',
        ];
        yield 'a unit that does not exist' => [
            '{"kind":"every","count":1,"unit":"hours","start":"2026-12-01","fromCompletion":false}',
        ];
        yield 'a day no month has' => ['{"kind":"day-of-month","day":32}'];
        yield 'a date no year has' => ['{"kind":"yearly","month":2,"day":30}'];
        yield 'no weekday at all' => ['{"kind":"weekdays","weekdays":[]}'];
        yield 'an eighth weekday' => ['{"kind":"weekdays","weekdays":[8]}'];
    }

    #[DataProvider('nonsense')]
    public function testWhatIsNotARuleIsRefused(string $json): void
    {
        $this->expectException(ConversionException::class);

        new RepeatType()->convertToPHPValue($json, new SQLitePlatform());
    }
}
