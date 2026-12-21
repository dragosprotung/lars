<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Task;

use Lares\Tasks\Model\Reminder;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Reminders;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Vec;

#[CoversClass(Round::class)]
#[CoversClass(Task::class)]
#[CoversClass(Reminder::class)]
final class RemindersOwedTest extends RemindersTestCase
{
    public function testWhatWasSaidIsNotOwedAgainAndWhatComesLaterStillIs(): void
    {
        $task = $this->reminding($this->task('2026-12-19 18:00'), new Reminders(on: true, daysBefore: 1));

        self::assertSame([], self::owed($task, '2026-12-18', '17:59'));
        self::assertSame(['before 18.12.2026 18:00'], self::owed($task, '2026-12-18', '18:00'));
        // Asked again before anything was noted, it is still owed.
        self::assertSame(['before 18.12.2026 18:00'], self::owed($task, '2026-12-18', '18:01'));

        $task->reminded(self::at('2026-12-18', '18:01'));

        self::assertSame([], self::owed($task, '2026-12-18', '18:02'));
        self::assertSame(['due 19.12.2026 18:00'], self::owed($task, '2026-12-19', '18:00'));

        // What was noted is never taken back by an earlier moment.
        $task->reminded(self::at('2026-12-19', '18:00'));
        $task->reminded(self::at('2026-12-10'));
        self::assertSame([], self::owed($task, '2026-12-19', '18:05'));
    }

    public function testAReminderHalfADayLateIsLetGoAndSoIsOneFromBeforeTheTaskWasThere(): void
    {
        $task = $this->reminding($this->task('2026-12-19 08:00'));

        self::assertSame(['due 19.12.2026 08:00'], self::owed($task, '2026-12-19', '19:59'));
        self::assertSame([], self::owed($task, '2026-12-19', '20:00'));

        // Added at noon on the first of December for that morning: its moment had passed before it existed.
        $late = $this->reminding($this->task('2026-12-01 09:00'));
        self::assertSame([], self::owed($late, '2026-12-01', '12:30'));
    }

    public function testARoundThatIsMovedOwesTheReminderOfItsNewDate(): void
    {
        $task = $this->reminding($this->task('2026-12-19 18:00'));
        $task->reminded(self::at('2026-12-19', '18:00'));

        $task->reschedule(
            self::day('2026-12-20'),
            $task->round()->time(),
            $this->dragos,
            self::at('2026-12-19', '19:00'),
        );

        self::assertSame([], self::owed($task, '2026-12-19', '23:00'));
        self::assertSame(['due 20.12.2026 18:00'], self::owed($task, '2026-12-20', '18:00'));
    }

    /**
     * @return list<string>
     */
    private static function owed(Task $task, string $day, string $time): array
    {
        return Vec\map($task->remindersOwed(self::at($day, $time)), self::written(...));
    }
}
