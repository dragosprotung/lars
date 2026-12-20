<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Task;

use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Refused;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(Task::class)]
#[CoversClass(Round::class)]
final class StatesTest extends TaskTestCase
{
    public function testOpenInProgressAndWaitingMoveFreelyAndTakeNothingAlong(): void
    {
        $task = $this->task();
        $round = $task->round();

        $task->start($this->dragos, self::at('2026-12-10', '09:00'));
        self::assertSame(State::InProgress, $round->state());
        self::assertSame(self::at('2026-12-10', '09:00')->getSeconds(), $round->startedAt()?->getSeconds());

        $task->wait($this->dragos, self::at('2026-12-11'), 'The part is on its way', self::day('2026-12-15'));
        self::assertSame(State::Waiting, $round->state());
        self::assertSame('The part is on its way', $round->reason());
        self::assertSame('2026-12-15', $round->checkAgain()?->asString());
        self::assertNull($round->startedAt());

        $task->start($this->dragos, self::at('2026-12-15'));
        self::assertSame(State::InProgress, $round->state());
        self::assertNull($round->reason());
        self::assertNull($round->checkAgain());

        $task->putBack($this->dragos, self::at('2026-12-16'));
        self::assertSame(State::Open, $round->state());
        self::assertNull($round->startedAt());
    }

    /**
     * @return iterable<string, array{string, string, State}>
     */
    public static function ends(): iterable
    {
        foreach (['open', 'in progress', 'waiting'] as $from) {
            yield $from . ' to done' => [$from, 'done', State::Done];
            yield $from . ' to skipped' => [$from, 'skipped', State::Skipped];
            yield $from . ' to closed' => [$from, 'closed', State::Closed];
        }
    }

    #[DataProvider('ends')]
    public function testEveryOpenStateGoesStraightToEveryEnd(string $from, string $to, State $state): void
    {
        $task = $this->task(repeat: self::everySaturday());
        $round = $task->round();
        $now = self::at('2026-12-19');

        match ($from) {
            'in progress' => $task->start($this->dragos, $now),
            'waiting' => $task->wait($this->dragos, $now, 'For the rain to stop', self::day('2026-12-20')),
            default => null,
        };
        match ($to) {
            'done' => $task->complete($this->dragos, $this->dragos, $now),
            'skipped' => $task->skip($this->dragos, $now),
            default => $task->close($this->dragos, $now),
        };

        self::assertSame($state, $round->state());
        self::assertTrue($round->isEnded());
        self::assertSame($now->getSeconds(), $round->endedAt()?->getSeconds());
        self::assertNull($round->startedAt());
        self::assertNull($round->reason());
        self::assertNull($round->checkAgain());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function whatAnEndedTaskRefuses(): iterable
    {
        yield 'start' => ['start'];
        yield 'wait' => ['wait'];
        yield 'put back' => ['put back'];
        yield 'complete' => ['complete'];
        yield 'close' => ['close'];
        yield 'another date' => ['reschedule'];
        yield 'delegate' => ['delegate'];
    }

    #[DataProvider('whatAnEndedTaskRefuses')]
    public function testATaskThatHasEndedTakesNothingMore(string $action): void
    {
        $task = $this->task();
        $now = self::at('2026-12-19');
        $task->close($this->dragos, $now);

        $this->expectExceptionObject(Refused::ended());

        match ($action) {
            'start' => $task->start($this->dragos, $now),
            'wait' => $task->wait($this->dragos, $now),
            'put back' => $task->putBack($this->dragos, $now),
            'complete' => $task->complete($this->dragos, $this->dragos, $now),
            'close' => $task->close($this->dragos, $now),
            'reschedule' => $task->reschedule(self::day('2026-12-24'), null, $this->dragos, $now),
            default => $task->delegate($this->oana, $this->dragos, $now),
        };
    }
}
