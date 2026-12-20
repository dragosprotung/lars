<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Model\Calendar;

use Lares\Core\Model\Calendar\ClockTime;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psl\DateTime\Exception\UnexpectedValueException;

#[CoversClass(ClockTime::class)]
final class ClockTimeTest extends TestCase
{
    public function testItIsWrittenAndReadWithTwoDigitsEach(): void
    {
        self::assertSame('07:05', ClockTime::of(7, 5)->asString());
        self::assertSame('18:00', ClockTime::fromString('18:00')->asString());
        self::assertTrue(ClockTime::of(18, 0)->equals(ClockTime::fromString('18:00')));
        self::assertFalse(ClockTime::of(18, 0)->equals(ClockTime::of(18, 1)));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function noSuchTimes(): iterable
    {
        yield 'an hour 24' => ['24:00'];
        yield 'a minute 60' => ['10:60'];
        yield 'one digit' => ['7:05'];
        yield 'with seconds' => ['07:05:00'];
        yield 'nothing' => [''];
    }

    #[DataProvider('noSuchTimes')]
    public function testATimeNoClockShowsIsRefused(string $time): void
    {
        $this->expectException(UnexpectedValueException::class);

        ClockTime::fromString($time);
    }
}
