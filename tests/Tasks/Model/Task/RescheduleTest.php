<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Task;

use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Refused;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(Task::class)]
#[CoversClass(Round::class)]
final class RescheduleTest extends TaskTestCase
{
    public function testAOneOffTaskGetsAnotherDateOrNone(): void
    {
        $task = $this->task('2026-12-19 18:00');

        $task->reschedule(self::day('2026-12-24'), null, $this->dragos, self::at('2026-12-10'));
        self::assertSame('2026-12-24', $task->round()->day()?->asString());
        self::assertNull($task->round()->time());

        $task->reschedule(null, null, $this->dragos, self::at('2026-12-10'));
        self::assertNull($task->round()->day());
    }

    public function testARepeatingTaskCanNotLoseItsDate(): void
    {
        $task = $this->task('2026-12-12', repeat: self::everySaturday());

        $this->expectExceptionObject(Refused::repeatingNeedsADate());

        $task->reschedule(null, null, $this->dragos, self::at('2026-12-10'));
    }

    public function testEverySoOftenGoesOnFromTheDateItWasMovedTo(): void
    {
        $task = $this->task('2026-12-12', repeat: self::every(2, Unit::Weeks));

        $task->reschedule(self::day('2026-12-14'), null, $this->dragos, self::at('2026-12-10'));
        $task->complete($this->dragos, $this->dragos, self::at('2026-12-14'));

        self::assertSame(['2026-12-14', '2026-12-28'], self::days($task));
    }

    public function testARuleThatNamesItsDayKeepsItAfterARoundWasMoved(): void
    {
        $task = $this->task('2026-12-12', repeat: self::everySaturday());

        $task->reschedule(self::day('2026-12-15'), null, $this->dragos, self::at('2026-12-10'));
        $task->complete($this->dragos, $this->dragos, self::at('2026-12-15'));

        self::assertSame(['2026-12-15', '2026-12-19'], self::days($task));
    }
}
