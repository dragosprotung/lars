<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Task;

use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Sharing;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(Task::class)]
#[CoversClass(Round::class)]
final class DelegateTest extends TaskTestCase
{
    public function testADelegatedRoundIsTheDelegatesAloneAndTheNextIsTheTasksPeoplesAgain(): void
    {
        $task = $this->task(
            '2026-12-12',
            repeat: self::everySaturday(),
            people: [$this->dragos, $this->oana],
            sharing: Sharing::All,
        );
        $round = $task->round();

        $task->delegate($this->claude, $this->dragos, self::at('2026-12-10'));

        self::assertSame([$this->claude->asString()], self::ids($round->people()));
        self::assertSame([$this->claude->asString()], self::ids($round->stillToTick()));
        self::assertSame([$this->dragos->asString(), $this->oana->asString()], self::ids($task->people()));

        $task->complete($this->claude, $this->dragos, self::at('2026-12-12'));

        self::assertSame(State::Done, $round->state());
        self::assertNull($task->round()->delegate());
        self::assertSame([$this->dragos->asString(), $this->oana->asString()], self::ids($task->round()->people()));
    }

    public function testADelegatedRoundIsDoneByOneTickWhoeverDidItInTheEnd(): void
    {
        $task = $this->task(people: [$this->dragos, $this->oana], sharing: Sharing::All);
        $task->delegate($this->claude, $this->dragos, self::at('2026-12-10'));

        $task->complete($this->oana, $this->oana, self::at('2026-12-19'));

        self::assertSame(State::Done, $task->round()->state());
    }

    public function testADelegatedRoundCanBeGivenBack(): void
    {
        $task = $this->task(people: [$this->dragos, $this->oana]);
        $task->delegate($this->claude, $this->dragos, self::at('2026-12-10'));

        $task->delegate(null, $this->dragos, self::at('2026-12-11'));

        self::assertNull($task->round()->delegate());
        self::assertCount(2, $task->round()->people());
    }
}
