<?php

declare(strict_types=1);

namespace Lares\Tests\Core\Calendar;

use Lares\Core\Calendar\Dates;
use Lares\Core\Model\Calendar\Day;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;
use Symfony\Component\Translation\LocaleSwitcher;

#[CoversClass(Dates::class)]
final class DatesTest extends KernelTestCase
{
    /**
     * @return iterable<string, array{string, string, string, string, string}>
     */
    public static function languages(): iterable
    {
        yield 'English' => ['en', 'Sat 26.12.', 'Sat 02.01.2027', 'Tomorrow', 'January 2027'];
        yield 'German' => ['de', 'Sa. 26.12.', 'Sa. 02.01.2027', 'Morgen', 'Januar 2027'];
        yield 'Romanian' => ['ro', 'sâm. 26.12.', 'sâm. 02.01.2027', 'Mâine', 'ianuarie 2027'];
    }

    #[DataProvider('languages')]
    public function testADayIsWrittenDayBeforeMonthInTheReadersLanguage(
        string $language,
        string $thisYear,
        string $nextYear,
        string $tomorrow,
        string $month,
    ): void {
        $this->getContainerService(LocaleSwitcher::class)->setLocale($language);
        $dates = $this->getContainerService(Dates::class);
        $today = Day::fromString('2026-12-21');

        self::assertSame($thisYear, $dates->short(Day::fromString('2026-12-26'), $today));
        self::assertSame($nextYear, $dates->short(Day::fromString('2027-01-02'), $today));
        self::assertSame($tomorrow, $dates->near(Day::fromString('2026-12-22'), $today));
        self::assertSame($thisYear, $dates->near(Day::fromString('2026-12-26'), $today));
        self::assertSame($month, $dates->month(2027, 1));
    }

    public function testTodayAndYesterdayHaveTheirNames(): void
    {
        $dates = $this->getContainerService(Dates::class);
        $today = Day::fromString('2026-12-21');

        self::assertSame('Today', $dates->near($today, $today));
        self::assertSame('Yesterday', $dates->near(Day::fromString('2026-12-20'), $today));
        self::assertSame('Sat 19.12.', $dates->near(Day::fromString('2026-12-19'), $today));
    }
}
