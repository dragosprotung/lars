<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Command;

use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Command\AddStep\AddStep;
use Lares\Tasks\Command\AddTask\AddTask;
use Lares\Tasks\Command\AddTask\AddTaskHandler;
use Lares\Tasks\Command\CloneTask\CloneTask;
use Lares\Tasks\Command\CloneTask\CloneTaskHandler;
use Lares\Tasks\Command\CompleteTask\CompleteTask;
use Lares\Tasks\Command\DeleteTask\DeleteTask;
use Lares\Tasks\Command\DeleteTask\DeleteTaskHandler;
use Lares\Tasks\Command\EditTask\EditTask;
use Lares\Tasks\Command\EditTask\EditTaskHandler;
use Lares\Tasks\Command\RescheduleTask\RescheduleTask;
use Lares\Tasks\Command\RescheduleTask\RescheduleTaskHandler;
use Lares\Tasks\Command\SetReminders\SetReminders;
use Lares\Tasks\Command\SetReminders\SetRemindersHandler;
use Lares\Tasks\Command\StartTask\StartTask;
use Lares\Tasks\Model\Repeat\Every;
use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Repeat\Weekdays;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Action;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Model\Task\Priority;
use Lares\Tasks\Model\Task\Reminders;
use Lares\Tasks\Repository\NoSuchTask;
use Lares\Tasks\Repository\Tasks;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\DateTime\Weekday;

#[CoversClass(AddTaskHandler::class)]
#[CoversClass(EditTaskHandler::class)]
#[CoversClass(SetRemindersHandler::class)]
#[CoversClass(RescheduleTaskHandler::class)]
#[CoversClass(CloneTaskHandler::class)]
#[CoversClass(DeleteTaskHandler::class)]
final class TaskCommandsTest extends CommandTestCase
{
    public function testATaskIsAddedAtTheTimeItIs(): void
    {
        $now = self::itIs('2026-12-01', '08:15');
        $id = Task\Id::generate();

        $this->send(
            new AddTask(
                $id,
                new Definition('Take out the paper', people: [$this->oana]),
                Day::of(2026, 12, 3),
                ClockTime::of(7, 0),
                $this->dragos,
            ),
        );

        $task = $this->task($id);
        self::assertSame('Take out the paper', $task->definition()->title);
        self::assertTrue($task->people()[0]->equals($this->oana));
        self::assertSame($now->getSeconds(), $task->createdAt()->getSeconds());
        self::assertSame('2026-12-03', $task->round()->day()?->asString());
        self::assertSame('07:00', $task->round()->time()?->asString());
        self::assertSame($now->getSeconds(), $task->log()[0]->at()->getSeconds());
        self::assertTrue($task->log()[0]->by()->equals($this->dragos));
    }

    public function testATaskIsEditedAndItsRemindersAreSet(): void
    {
        self::itIs('2026-12-01');
        $id = $this->add();

        $this->send(
            new EditTask(
                $id,
                new Definition(
                    'Descale the kettle',
                    'With citric acid.',
                    Priority::High,
                    [$this->claude],
                    takesDays: 2,
                ),
                Day::fromString('2026-12-12'),
                null,
                $this->oana,
            ),
        );
        $this->send(new SetReminders($id, new Reminders(on: true, daysBefore: 3, atStart: true)));

        $task = $this->task($id);
        self::assertSame('Descale the kettle', $task->definition()->title);
        self::assertSame('With citric acid.', $task->definition()->notes);
        self::assertSame(Priority::High, $task->definition()->priority);
        self::assertTrue($task->people()[0]->equals($this->claude));
        self::assertSame(2, $task->takesDays());
        self::assertTrue($task->reminders()->on);
        self::assertSame(3, $task->reminders()->daysBefore);
        self::assertTrue($task->reminders()->atStart);
        self::assertSame(Action::Edited, $task->log()[1]->action);
        self::assertTrue($task->log()[1]->by()->equals($this->oana));
    }

    public function testARescheduledSeriesGoesOnFromTheNewDate(): void
    {
        self::itIs('2026-12-01');
        $id = $this->add('2026-12-12', new Every(2, Unit::Weeks, Day::of(2026, 12, 12)));

        $this->send(new RescheduleTask($id, Day::of(2026, 12, 14), ClockTime::of(18, 30), $this->oana));
        self::itIs('2026-12-14', '19:00');
        $this->send(new CompleteTask($id, $this->oana, $this->oana));

        $task = $this->task($id);
        self::assertSame(['2026-12-14', '2026-12-28'], self::days($task));
        self::assertSame('18:30', $task->round()->time()?->asString());
        self::assertSame(['from' => '2026-12-12', 'to' => '2026-12-14 18:30'], $task->log()[1]->details);
    }

    public function testACloneIsKeptBesideTheTaskItCameFrom(): void
    {
        self::itIs('2026-12-01');
        $id = $this->add('2026-12-12', new Weekdays(Weekday::Saturday));
        $this->send(new AddStep($id, Step\Id::generate(), 'Buy the tablets', $this->oana, Day::of(2026, 12, 10)));
        $this->send(new StartTask($id, $this->dragos));
        $as = Task\Id::generate();

        self::itIs('2026-12-05');
        $this->send(new CloneTask($id, $as, $this->oana));

        $clone = $this->task($as);
        self::assertSame('Descale the coffee maker', $clone->definition()->title);
        self::assertSame(['2026-12-12'], self::days($clone));
        self::assertSame('Buy the tablets', $clone->round()->steps()[0]->title());
        self::assertSame('2026-12-10', $clone->round()->steps()[0]->day()?->asString());
        self::assertSame([Action::Cloned], [$clone->log()[0]->action]);
        self::assertSame(['from' => $id->asString()], $clone->log()[0]->details);
        self::assertCount(2, $this->task($id)->log());
    }

    public function testADeletedTaskIsGoneWithAllItEverWas(): void
    {
        self::itIs('2026-12-12');
        $id = $this->add('2026-12-12', new Weekdays(Weekday::Saturday));
        $other = $this->add();
        $this->send(new AddStep($id, Step\Id::generate(), 'Buy the tablets'));
        $this->send(new CompleteTask($id, $this->dragos, $this->dragos));

        self::assertSame([3, 2, 1, 3], [
            $this->rows('tasks_round'),
            $this->rows('tasks_step'),
            $this->rows('tasks_tick'),
            $this->rows('tasks_log'),
        ]);

        $this->send(new DeleteTask($id));

        self::assertNull($this->getContainerService(Tasks::class)->find($id));
        self::assertSame([1, 1, 0, 0, 1], [
            $this->rows('tasks_task'),
            $this->rows('tasks_round'),
            $this->rows('tasks_step'),
            $this->rows('tasks_tick'),
            $this->rows('tasks_log'),
        ]);
        self::assertFalse($this->task($other)->isEnded());
    }

    public function testATaskThatIsNotThereIsSaidSo(): void
    {
        $this->expectException(NoSuchTask::class);

        $this->send(new StartTask(Task\Id::generate(), $this->dragos));
    }
}
