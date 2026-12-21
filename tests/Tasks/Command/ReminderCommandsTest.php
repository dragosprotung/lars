<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Command;

use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Command\NoteReminders\NoteReminders;
use Lares\Tasks\Command\NoteReminders\NoteRemindersHandler;
use Lares\Tasks\Command\SetReminders\SetReminders;
use Lares\Tasks\Model\Reminder;
use Lares\Tasks\Model\Reminder\Kind;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Reminders;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\DateTime\Timestamp;
use Psl\Vec;

#[CoversClass(NoteRemindersHandler::class)]
final class ReminderCommandsTest extends CommandTestCase
{
    public function testWhatARoundHasSaidIsKeptWithIt(): void
    {
        self::itIs('2026-12-01');
        $id = $this->add('2026-12-12');
        $this->send(new SetReminders($id, new Reminders(on: true, daysBefore: 1)));

        self::assertSame([Kind::Before], self::kinds($this->task($id), self::moment('2026-12-11', time: '09:00')));

        $this->send(new NoteReminders($id, self::moment('2026-12-11', time: '09:00')));

        self::assertSame([], self::kinds($this->task($id), self::moment('2026-12-11', time: '09:01')));
        self::assertSame([Kind::Due], self::kinds($this->task($id), self::moment('2026-12-12', time: '09:00')));

        // A task that is gone in the meantime is nothing to stumble over.
        $this->send(new NoteReminders(Task\Id::generate(), self::moment('2026-12-12', time: '09:00')));
    }

    private static function moment(string $day, string $time): Timestamp
    {
        return Day::fromString($day)->at(ClockTime::fromString($time));
    }

    /**
     * @return list<Kind>
     */
    private static function kinds(Task $task, Timestamp $now): array
    {
        return Vec\map($task->remindersOwed($now), static fn(Reminder $one): Kind => $one->kind);
    }
}
