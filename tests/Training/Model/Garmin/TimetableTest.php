<?php

declare(strict_types=1);

namespace Lares\Tests\Training\Model\Garmin;

use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Part;
use Lares\Training\Model\Garmin\Sync;
use Lares\Training\Model\Garmin\Timetable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psl\DateTime\Timestamp;
use Psl\Str;

#[CoversClass(Sync::class)]
#[CoversClass(Timetable::class)]
final class TimetableTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function moments(): iterable
    {
        yield 'in the night' => ['2026-12-22 08:29', '2026-12-21 23:00'];
        yield 'in the morning, to the minute' => ['2026-12-22 08:30', '2026-12-22 08:30'];
        yield 'in the evening' => ['2026-12-22 22:59', '2026-12-22 08:30'];
        yield 'at the second time' => ['2026-12-22 23:00', '2026-12-22 23:00'];
        yield 'in summer' => ['2027-07-01 09:00', '2027-07-01 08:30'];
    }

    #[DataProvider('moments')]
    public function testTheLastMomentThatHasCome(string $now, string $due): void
    {
        self::assertSame(self::at($due)->getSeconds(), Timetable::lastDue(self::at($now))->getSeconds());
    }

    public function testWhatWasDoneIsOwedAgainOnlyAtTheNextMoment(): void
    {
        $sync = new Sync(Person\Id::generate(), Part::Weight, self::at('2026-12-22 08:30'));
        $sync->done(self::at('2026-12-22 08:31'));

        self::assertFalse($sync->isOwed(self::at('2026-12-22 08:30'), self::at('2026-12-22 22:00')));
        self::assertTrue($sync->isOwed(self::at('2026-12-22 23:00'), self::at('2026-12-22 23:00')));
    }

    public function testWhatFailedIsTriedAgainAfterHalfAnHour(): void
    {
        $due = self::at('2026-12-22 08:30');
        $sync = new Sync(Person\Id::generate(), Part::Weight, $due);
        $sync->failed('unreachable', '', self::at('2026-12-22 08:31'));

        self::assertFalse($sync->isOwed($due, self::at('2026-12-22 09:00')));
        self::assertTrue($sync->isOwed($due, self::at('2026-12-22 09:01')));

        $sync->done(self::at('2026-12-22 09:01'));
        self::assertSame('', $sync->trouble());
        self::assertFalse($sync->isOwed($due, self::at('2026-12-22 10:00')));
    }

    private static function at(string $moment): Timestamp
    {
        return Day::fromString(Str\slice($moment, offset: 0, length: 10))->at(ClockTime::fromString(Str\slice(
            $moment,
            offset: 11,
        )));
    }
}
