<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Components;

use Lares\Core\Calendar\Dates;
use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Components\TaskView\Repeats;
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
use Psl\DateTime\Weekday;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;
use Symfony\Component\Translation\LocaleSwitcher;

#[CoversClass(Repeats::class)]
#[CoversClass(Dates::class)]
final class RepeatsTest extends KernelTestCase
{
    /**
     * @return iterable<string, array{string, Repeat, string}>
     */
    public static function rules(): iterable
    {
        $from = Day::fromString('2026-12-21');

        yield 'every day' => ['en', new Every(1, Unit::Days, $from), 'Every day'];
        yield 'every few weeks' => ['en', new Every(2, Unit::Weeks, $from), 'Every 2 weeks'];
        yield 'every year' => ['en', new Every(1, Unit::Years, $from), 'Every year'];
        yield 'counted from the day it was done' => [
            'en',
            new Every(3, Unit::Months, $from, fromCompletion: true),
            'Every 3 months, counted from the day it was done',
        ];
        yield 'on weekdays' => ['en', new Weekdays(Weekday::Thursday, Weekday::Monday), 'Every Monday and Thursday'];
        yield 'on every weekday' => ['en', new Weekdays(...Weekday::cases()), 'Every day'];
        yield 'the second Saturday' => [
            'en',
            new NthWeekday(Nth::Second, Weekday::Saturday),
            'On the second Saturday of the month',
        ];
        yield 'the last Friday' => [
            'en',
            new NthWeekday(Nth::Last, Weekday::Friday),
            'On the last Friday of the month',
        ];
        yield 'the first of the month' => ['en', new DayOfMonth(1), 'On the 1st of the month'];
        yield 'the 22nd' => ['en', new DayOfMonth(22), 'On the 22nd of the month'];
        yield 'the 15th' => ['en', new DayOfMonth(15), 'On the 15th of the month'];
        yield 'the end of the month' => ['en', new DayOfMonth(31), 'On the last day of the month'];
        yield 'every year on a day' => ['en', new Yearly(12, 24), 'Every year on 24.12.'];

        yield 'German: every few weeks' => ['de', new Every(2, Unit::Weeks, $from), 'Alle 2 Wochen'];
        yield 'German: every month' => ['de', new Every(1, Unit::Months, $from), 'Jeden Monat'];
        yield 'German: on weekdays' => [
            'de',
            new Weekdays(Weekday::Monday, Weekday::Thursday),
            'Jeden Montag und Donnerstag',
        ];
        yield 'German: the second Saturday' => [
            'de',
            new NthWeekday(Nth::Second, Weekday::Saturday),
            'Am zweiten Samstag im Monat',
        ];
        yield 'German: the 15th' => ['de', new DayOfMonth(15), 'Am 15. des Monats'];
        yield 'German: every year on a day' => ['de', new Yearly(3, 5), 'Jedes Jahr am 05.03.'];

        yield 'Romanian: every few weeks' => ['ro', new Every(2, Unit::Weeks, $from), 'La fiecare 2 săptămâni'];
        yield 'Romanian: every twenty days' => ['ro', new Every(20, Unit::Days, $from), 'La fiecare 20 de zile'];
        yield 'Romanian: on weekdays' => [
            'ro',
            new Weekdays(Weekday::Monday, Weekday::Thursday),
            'În fiecare luni și joi',
        ];
        yield 'Romanian: the second Saturday' => [
            'ro',
            new NthWeekday(Nth::Second, Weekday::Saturday),
            'În a doua sâmbătă din lună',
        ];
        yield 'Romanian: the 15th' => ['ro', new DayOfMonth(15), 'Pe 15 ale lunii'];
        yield 'Romanian: the end of the month' => ['ro', new DayOfMonth(31), 'În ultima zi a lunii'];
    }

    #[DataProvider('rules')]
    public function testARuleIsSaidInWords(string $language, Repeat $rule, string $words): void
    {
        $this->getContainerService(LocaleSwitcher::class)->setLocale($language);

        self::assertSame($words, $this->getContainerService(Repeats::class)->inWords($rule));
    }

    public function testAMomentIsWrittenOnTheHousesClocks(): void
    {
        $dates = $this->getContainerService(Dates::class);
        $day = Day::fromString('2026-07-05');

        self::assertSame('Sunday 05.07.2026', $dates->long($day));
        // In summer the house is two hours ahead of the clock the moment is kept by.
        self::assertSame('05.07.2026 18:04', $dates->moment(Day::fromString('2026-07-05')->at(ClockTime::of(18, 4))));
    }
}
