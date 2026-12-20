<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Task;

use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Round\Tick;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Refused;
use Lares\Tasks\Model\Task\Sharing;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(Task::class)]
#[CoversClass(Round::class)]
#[CoversClass(Tick::class)]
final class SharedAsAllTest extends TaskTestCase
{
    public function testSharedAsAllItIsDoneWithTheLastPersonsTickAtThatMoment(): void
    {
        $task = $this->task(people: [$this->dragos, $this->oana], sharing: Sharing::All);
        $round = $task->round();

        $task->complete($this->oana, $this->oana, self::at('2026-12-18'));

        self::assertSame(State::Open, $round->state());
        self::assertSame([$this->dragos->asString()], self::ids($round->stillToTick()));

        $task->complete($this->dragos, $this->dragos, self::at('2026-12-19', '21:00'));

        self::assertSame(State::Done, $round->state());
        self::assertSame(self::at('2026-12-19', '21:00')->getSeconds(), $round->endedAt()?->getSeconds());
        self::assertCount(2, $round->ticks());
    }

    public function testSharedAsAllSomeoneWhoIsNotOneOfThemCanNotHaveDoneIt(): void
    {
        $task = $this->task(people: [$this->dragos, $this->oana], sharing: Sharing::All);

        $this->expectExceptionObject(Refused::notOneOfItsPeople());

        $task->complete($this->claude, $this->dragos, self::at('2026-12-19'));
    }

    public function testNobodyDoesItTwice(): void
    {
        $task = $this->task(people: [$this->dragos, $this->oana], sharing: Sharing::All);
        $task->complete($this->oana, $this->oana, self::at('2026-12-18'));

        $this->expectExceptionObject(Refused::alreadyTicked());

        $task->complete($this->oana, $this->oana, self::at('2026-12-19'));
    }

    public function testATickIsTakenBackWhileTheRoundIsOpen(): void
    {
        $task = $this->task(people: [$this->dragos, $this->oana], sharing: Sharing::All);
        $task->complete($this->oana, $this->oana, self::at('2026-12-18'));

        $task->takeBack($this->oana, $this->dragos, self::at('2026-12-18'));

        self::assertSame([], $task->round()->ticks());
        self::assertCount(2, $task->round()->stillToTick());
    }

    public function testATickThatIsNotThereCanNotBeTakenBack(): void
    {
        $task = $this->task(people: [$this->dragos, $this->oana], sharing: Sharing::All);

        $this->expectExceptionObject(Refused::notTicked());

        $task->takeBack($this->oana, $this->dragos, self::at('2026-12-18'));
    }

    public function testSharedAsAllTheNextRoundComesWithTheLastTickAndCountsFromItsDay(): void
    {
        $task = $this->task(
            '2026-12-01',
            repeat: self::every(10, Unit::Days, fromCompletion: true),
            people: [$this->dragos, $this->oana],
            sharing: Sharing::All,
        );

        $task->complete($this->oana, $this->oana, self::at('2026-12-02'));
        self::assertSame(['2026-12-01'], self::days($task));

        $task->complete($this->dragos, $this->dragos, self::at('2026-12-05'));
        self::assertSame(['2026-12-01', '2026-12-15'], self::days($task));
        self::assertCount(2, $task->round()->stillToTick());
    }

    public function testSharedAsAllByOnePersonIsThatPersonsAlone(): void
    {
        $task = $this->task(people: [$this->dragos], sharing: Sharing::All);

        $task->complete($this->oana, $this->oana, self::at('2026-12-19'));

        self::assertSame(State::Done, $task->round()->state());
    }
}
