<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Command;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Command\CloseTask\CloseTask;
use Lares\Tasks\Command\CloseTask\CloseTaskHandler;
use Lares\Tasks\Command\CompleteTask\CompleteTask;
use Lares\Tasks\Command\CompleteTask\CompleteTaskHandler;
use Lares\Tasks\Command\DelegateTask\DelegateTask;
use Lares\Tasks\Command\DelegateTask\DelegateTaskHandler;
use Lares\Tasks\Command\PutTaskBack\PutTaskBack;
use Lares\Tasks\Command\PutTaskBack\PutTaskBackHandler;
use Lares\Tasks\Command\ReopenTask\ReopenTask;
use Lares\Tasks\Command\ReopenTask\ReopenTaskHandler;
use Lares\Tasks\Command\SetTaskWaiting\SetTaskWaiting;
use Lares\Tasks\Command\SetTaskWaiting\SetTaskWaitingHandler;
use Lares\Tasks\Command\SkipTask\SkipTask;
use Lares\Tasks\Command\SkipTask\SkipTaskHandler;
use Lares\Tasks\Command\StartTask\StartTask;
use Lares\Tasks\Command\StartTask\StartTaskHandler;
use Lares\Tasks\Command\TakeBackTick\TakeBackTick;
use Lares\Tasks\Command\TakeBackTick\TakeBackTickHandler;
use Lares\Tasks\Model\Repeat\Weekdays;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Task\Refused;
use Lares\Tasks\Model\Task\Sharing;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\DateTime\Weekday;

#[CoversClass(StartTaskHandler::class)]
#[CoversClass(SetTaskWaitingHandler::class)]
#[CoversClass(PutTaskBackHandler::class)]
#[CoversClass(DelegateTaskHandler::class)]
#[CoversClass(CompleteTaskHandler::class)]
#[CoversClass(TakeBackTickHandler::class)]
#[CoversClass(SkipTaskHandler::class)]
#[CoversClass(CloseTaskHandler::class)]
#[CoversClass(ReopenTaskHandler::class)]
final class RoundCommandsTest extends CommandTestCase
{
    public function testATaskIsStartedSetWaitingAndPutBack(): void
    {
        self::itIs('2026-12-01');
        $id = $this->add();

        $started = self::itIs('2026-12-02', '09:00');
        $this->send(new StartTask($id, $this->dragos));
        self::assertSame(State::InProgress, $this->task($id)->round()->state());
        self::assertSame($started->getSeconds(), $this->task($id)->round()->startedAt()?->getSeconds());

        $this->send(new SetTaskWaiting($id, $this->dragos, 'No tablets left', Day::of(2026, 12, 8)));
        $round = $this->task($id)->round();
        self::assertSame(State::Waiting, $round->state());
        self::assertSame('No tablets left', $round->reason());
        self::assertSame('2026-12-08', $round->checkAgain()?->asString());
        self::assertNull($round->startedAt());

        $this->send(new PutTaskBack($id, $this->oana));
        $round = $this->task($id)->round();
        self::assertSame(State::Open, $round->state());
        self::assertNull($round->reason());
        self::assertNull($round->checkAgain());
    }

    public function testARoundIsHandedToSomeoneAndBack(): void
    {
        self::itIs('2026-12-01');
        $id = $this->add();

        $this->send(new DelegateTask($id, $this->claude, $this->dragos));
        self::assertTrue($this->task($id)->round()->delegate()?->equals($this->claude));
        self::assertCount(1, $this->task($id)->round()->people());

        $this->send(new DelegateTask($id, null, $this->dragos));
        self::assertNull($this->task($id)->round()->delegate());
        self::assertCount(2, $this->task($id)->round()->people());
    }

    public function testDoneLateTheNextRoundIsCountedFromTheDayItIs(): void
    {
        self::itIs('2026-12-01');
        $id = $this->add('2026-12-12', new Weekdays(Weekday::Saturday));

        $now = self::itIs('2026-12-23', '21:00');
        $this->send(new CompleteTask($id, $this->oana, $this->dragos, Day::of(2026, 12, 22), 'Before the guests came'));

        $task = $this->task($id);
        self::assertSame(['2026-12-12', '2026-12-26'], self::days($task));
        self::assertSame(State::Done, $task->rounds()[0]->state());
        self::assertSame($now->getSeconds(), $task->rounds()[0]->endedAt()?->getSeconds());

        $tick = $task->rounds()[0]->ticks()[0];
        self::assertTrue($tick->person()->equals($this->oana));
        self::assertTrue($tick->by()->equals($this->dragos));
        self::assertSame('2026-12-22', $tick->on->asString());
        self::assertSame('Before the guests came', $tick->note);
        self::assertSame($now->getSeconds(), $tick->at()->getSeconds());
    }

    public function testSharedAsAllATickIsKeptAndTakenBack(): void
    {
        self::itIs('2026-12-12');
        $id = $this->add(sharing: Sharing::All);

        $this->send(new CompleteTask($id, $this->oana, $this->oana));
        self::assertSame(State::Open, $this->task($id)->round()->state());
        self::assertCount(1, $this->task($id)->round()->ticks());
        self::assertTrue($this->task($id)->round()->stillToTick()[0]->equals($this->dragos));

        $this->send(new TakeBackTick($id, $this->oana, $this->dragos));
        self::assertSame([], $this->task($id)->round()->ticks());
        self::assertSame(0, $this->rows('tasks_tick'));

        $this->send(new CompleteTask($id, $this->oana, $this->oana));
        $this->send(new CompleteTask($id, $this->dragos, $this->dragos));
        self::assertSame(State::Done, $this->task($id)->round()->state());
        self::assertCount(2, $this->task($id)->round()->ticks());
    }

    public function testARoundIsSkipped(): void
    {
        self::itIs('2026-12-10');
        $id = $this->add('2026-12-12', new Weekdays(Weekday::Saturday));

        $this->send(new SkipTask($id, $this->dragos));

        $task = $this->task($id);
        self::assertSame(['2026-12-12', '2026-12-19'], self::days($task));
        self::assertSame(State::Skipped, $task->rounds()[0]->state());
    }

    public function testATaskIsClosedAndReopened(): void
    {
        self::itIs('2026-12-10');
        $id = $this->add();

        $this->send(new CloseTask($id, $this->dragos));
        self::assertTrue($this->task($id)->isEnded());
        self::assertSame(State::Closed, $this->task($id)->round()->state());

        $this->send(new ReopenTask($id, $this->oana));
        self::assertFalse($this->task($id)->isEnded());
        self::assertNull($this->task($id)->round()->endedAt());
    }

    public function testADoneTaskIsReopenedWithoutTheTickThatEndedIt(): void
    {
        self::itIs('2026-12-10');
        $id = $this->add();
        $this->send(new CompleteTask($id, $this->dragos, $this->dragos));

        $this->send(new ReopenTask($id, $this->dragos));

        self::assertSame(State::Open, $this->task($id)->round()->state());
        self::assertSame(0, $this->rows('tasks_tick'));
    }

    public function testWhatTheTaskRefusesComesOutAsItIs(): void
    {
        self::itIs('2026-12-10');
        $id = $this->add();

        $this->expectExceptionObject(Refused::notRepeating());

        $this->send(new SkipTask($id, $this->dragos));
    }
}
