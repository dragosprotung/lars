<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Form;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Form\RepeatDraft;
use Lares\Tasks\Form\RepeatKind;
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

#[CoversClass(RepeatDraft::class)]
final class RepeatDraftTest extends TestCase
{
    /**
     * @return iterable<string, array{Repeat, RepeatKind}>
     */
    public static function rules(): iterable
    {
        $start = Day::fromString('2026-12-21');

        yield 'every few weeks' => [new Every(2, Unit::Weeks, $start), RepeatKind::Every];
        yield 'counted from the day it was done' => [
            new Every(3, Unit::Months, $start, fromCompletion: true),
            RepeatKind::Every,
        ];
        yield 'on weekdays' => [new Weekdays(Weekday::Monday, Weekday::Thursday), RepeatKind::Weekdays];
        yield 'the last Friday' => [new NthWeekday(Nth::Last, Weekday::Friday), RepeatKind::NthWeekday];
        yield 'a day of the month' => [new DayOfMonth(31), RepeatKind::DayOfMonth];
        yield 'every year on a date' => [new Yearly(2, 29), RepeatKind::Yearly];
    }

    #[DataProvider('rules')]
    public function testARuleIsHeldAndMadeAgainTheSame(Repeat $rule, RepeatKind $kind): void
    {
        $start = Day::fromString('2026-12-21');
        $draft = RepeatDraft::around($rule, $start);

        self::assertSame($kind, $draft->kind);
        self::assertTrue($draft->rule($start)?->isSameRuleAs($rule));
    }

    public function testWithoutARuleEveryKindStartsAsTheTasksDay(): void
    {
        // The 21st of December 2026 is the third Monday of its month.
        $draft = RepeatDraft::around(null, Day::fromString('2026-12-21'));

        self::assertSame(RepeatKind::None, $draft->kind);
        self::assertNull($draft->rule(Day::fromString('2026-12-21')));
        self::assertSame([Weekday::Monday], $draft->weekdays);
        self::assertSame([Nth::Third, Weekday::Monday], [$draft->nth, $draft->weekday]);
        self::assertSame([21, 12, 21], [$draft->dayOfMonth, $draft->month, $draft->dayOfYear]);
        self::assertSame(Nth::Last, RepeatDraft::around(null, Day::fromString('2026-12-29'))->nth);
        self::assertSame(Nth::First, RepeatDraft::around(null, Day::fromString('2026-12-07'))->nth);
    }

    public function testWhatDoesNotMakeARuleMakesNone(): void
    {
        $start = Day::fromString('2026-12-21');

        $weekdays = RepeatDraft::around(null, $start);
        $weekdays->kind = RepeatKind::Weekdays;
        $weekdays->weekdays = [];
        self::assertNull($weekdays->rule($start));

        $every = RepeatDraft::around(null, $start);
        $every->kind = RepeatKind::Every;
        $every->count = null;
        self::assertNull($every->rule($start));

        $yearly = RepeatDraft::around(null, $start);
        $yearly->kind = RepeatKind::Yearly;
        $yearly->month = 2;
        $yearly->dayOfYear = 30;
        self::assertNull($yearly->rule($start));
    }
}
