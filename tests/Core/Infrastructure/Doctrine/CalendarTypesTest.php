<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Infrastructure\Doctrine;

use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Types\ConversionException;
use Lares\Core\Infrastructure\Doctrine\ClockTimeType;
use Lares\Core\Infrastructure\Doctrine\DayType;
use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DayType::class)]
#[CoversClass(ClockTimeType::class)]
final class CalendarTypesTest extends TestCase
{
    public function testADayIsKeptAsTextThatSortsAsTheDaysDo(): void
    {
        $type = new DayType();
        $platform = new SQLitePlatform();

        self::assertSame('2026-03-07', $type->convertToDatabaseValue(Day::of(2026, 3, 7), $platform));
        self::assertSame('2026-03-07', $type->convertToPHPValue('2026-03-07', $platform)?->asString());
        self::assertNull($type->convertToDatabaseValue(null, $platform));
        self::assertNull($type->convertToPHPValue(null, $platform));
    }

    public function testAClockTimeIsKeptAsTextThatSortsAsTheTimesDo(): void
    {
        $type = new ClockTimeType();
        $platform = new SQLitePlatform();

        self::assertSame('07:05', $type->convertToDatabaseValue(ClockTime::of(7, 5), $platform));
        self::assertSame('07:05', $type->convertToPHPValue('07:05', $platform)?->asString());
        self::assertNull($type->convertToDatabaseValue(null, $platform));
        self::assertNull($type->convertToPHPValue(null, $platform));
    }

    public function testADayTheCalendarDoesNotHaveIsRefused(): void
    {
        $this->expectException(ConversionException::class);

        new DayType()->convertToPHPValue('2026-02-30', new SQLitePlatform());
    }

    public function testATimeNoClockShowsIsRefused(): void
    {
        $this->expectException(ConversionException::class);

        new ClockTimeType()->convertToPHPValue('24:00', new SQLitePlatform());
    }

    public function testSomethingThatIsNoDayIsRefused(): void
    {
        $this->expectException(ConversionException::class);

        new DayType()->convertToDatabaseValue('2026-03-07', new SQLitePlatform());
    }
}
