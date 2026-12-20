<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Task;

use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Round\Tick;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Sharing;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(Task::class)]
#[CoversClass(Round::class)]
#[CoversClass(Tick::class)]
final class SharedAsAnyTest extends TaskTestCase
{
    public function testSharedAsAnyOneOfThemDoesItAndItIsDone(): void
    {
        $task = $this->task(people: [$this->dragos, $this->oana]);

        self::assertSame([$this->dragos->asString(), $this->oana->asString()], self::ids($task->round()->people()));

        $task->complete($this->oana, $this->oana, self::at('2026-12-19'));

        self::assertSame(State::Done, $task->round()->state());
        self::assertSame([], $task->round()->stillToTick());
    }

    public function testWhoDidItAndWhoTickedItAreBothKept(): void
    {
        $task = $this->task(people: [$this->claude]);

        $task->complete(
            $this->claude,
            $this->dragos,
            self::at('2026-12-20', '08:30'),
            self::day('2026-12-19'),
            'Used the last tablets',
        );

        $tick = $task->round()->ticks()[0];
        self::assertTrue($tick->person()->equals($this->claude));
        self::assertTrue($tick->by()->equals($this->dragos));
        self::assertSame(self::at('2026-12-20', '08:30')->getSeconds(), $tick->at()->getSeconds());
        self::assertSame('2026-12-19', $tick->on->asString());
        self::assertSame('Used the last tablets', $tick->note);
    }

    public function testSharedAsAnySomeoneElseCanHaveDoneIt(): void
    {
        $task = $this->task(people: [$this->claude]);

        $task->complete($this->oana, $this->oana, self::at('2026-12-19'));

        self::assertSame(State::Done, $task->round()->state());
        self::assertTrue($task->round()->ticks()[0]->person()->equals($this->oana));
    }

    public function testATaskWithNobodyOnItIsAnyones(): void
    {
        $task = $this->task(people: [], sharing: Sharing::All);

        self::assertSame([], $task->round()->people());

        $task->complete($this->oana, $this->oana, self::at('2026-12-19'));

        self::assertSame(State::Done, $task->round()->state());
    }
}
