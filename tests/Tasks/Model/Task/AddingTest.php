<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Task;

use Lares\Core\Model\Calendar\ClockTime;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Model\Task\Refused;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(Task::class)]
#[CoversClass(Round::class)]
final class AddingTest extends TaskTestCase
{
    public function testANewTaskHasOneOpenRoundOnItsDate(): void
    {
        $task = $this->task('2026-12-19 18:00');

        self::assertSame(['2026-12-19'], self::days($task));
        self::assertSame('18:00', $task->round()->time()?->asString());
        self::assertSame(State::Open, $task->round()->state());
        self::assertFalse($task->isEnded());
    }

    public function testATaskNeedsNoDate(): void
    {
        $task = $this->task(day: null);

        self::assertNull($task->round()->day());
        self::assertFalse($task->round()->isOverdue(self::at('2030-01-01')));
    }

    public function testARepeatingTaskNeedsADate(): void
    {
        $this->expectExceptionObject(Refused::repeatingNeedsADate());

        $this->task(day: null, repeat: self::everySaturday());
    }

    public function testATimeNeedsADate(): void
    {
        $this->expectExceptionObject(Refused::timeNeedsADate());

        new Task(
            Task\Id::generate(),
            new Definition('Descale the coffee maker'),
            null,
            ClockTime::fromString('18:00'),
            $this->dragos,
            self::at('2026-12-01'),
        );
    }
}
