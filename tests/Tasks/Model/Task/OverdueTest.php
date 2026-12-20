<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Task;

use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Task;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(Task::class)]
#[CoversClass(Round::class)]
final class OverdueTest extends TaskTestCase
{
    /**
     * @return iterable<string, array{null|string, string, string, bool}>
     */
    public static function moments(): iterable
    {
        yield 'without a time, on its day in the evening' => [null, '2026-12-19', '23:59', false];
        yield 'without a time, the next day at midnight' => [null, '2026-12-20', '00:00', true];
        yield 'with a time, a minute before it' => ['18:00', '2026-12-19', '17:59', false];
        yield 'with a time, at that minute' => ['18:00', '2026-12-19', '18:00', false];
        yield 'with a time, a minute after it' => ['18:00', '2026-12-19', '18:01', true];
        yield 'with a time, the day before' => ['18:00', '2026-12-18', '23:00', false];
    }

    #[DataProvider('moments')]
    public function testARoundIsOverdueOnceItsTimeHasPassedOrItsDayIsOver(
        ?string $time,
        string $day,
        string $clock,
        bool $overdue,
    ): void {
        self::assertSame(
            $overdue,
            $this
                ->task($time === null ? '2026-12-19' : '2026-12-19 ' . $time)
                ->round()
                ->isOverdue(self::at($day, $clock)),
        );
    }

    public function testARoundThatHasEndedIsNotOverdue(): void
    {
        $task = $this->task('2026-12-19');

        $task->complete($this->dragos, $this->dragos, self::at('2026-12-24'));

        self::assertFalse($task->round()->isOverdue(self::at('2026-12-24')));
    }

    public function testATaskThatTakesLongIsToBeStartedThatManyDaysBeforeAndIsOverdueNoEarlier(): void
    {
        $round = $this->task('2026-12-19', takesDays: 3)->round();

        self::assertSame('2026-12-16', $round->startBy()?->asString());
        self::assertFalse($round->isOverdue(self::at('2026-12-19', '23:59')));
        self::assertTrue($round->isOverdue(self::at('2026-12-20', '00:00')));
        self::assertNull($this->task('2026-12-19')->round()->startBy());
        self::assertNull($this->task(day: null, takesDays: 3)->round()->startBy());
    }
}
