<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Task;

use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Refused;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(Task::class)]
#[CoversClass(Round::class)]
final class SkipAndCloseTest extends TaskTestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function skips(): iterable
    {
        yield 'ahead of its day' => ['2026-12-10', '2026-12-19'];
        yield 'on its day' => ['2026-12-12', '2026-12-19'];
        yield 'two weeks late' => ['2026-12-27', '2027-01-02'];
    }

    #[DataProvider('skips')]
    public function testASkippedRoundIsFollowedLikeOneDoneLate(string $skippedOn, string $next): void
    {
        $task = $this->task('2026-12-12', repeat: self::everySaturday());

        $task->skip($this->dragos, self::at($skippedOn));

        self::assertSame(['2026-12-12', $next], self::days($task));
        self::assertSame(State::Skipped, $task->rounds()[0]->state());
        self::assertSame([], $task->rounds()[0]->ticks());
    }

    public function testSkippingCountsOnTheScheduleAlsoWhenDoingCountsFromCompletion(): void
    {
        $task = $this->task('2026-12-01', repeat: self::every(30, Unit::Days, fromCompletion: true));

        $task->skip($this->dragos, self::at('2026-12-20'));

        self::assertSame(['2026-12-01', '2026-12-31'], self::days($task));
    }

    public function testAOneOffTaskHasNothingToSkipTo(): void
    {
        $this->expectExceptionObject(Refused::notRepeating());

        $this->task()->skip($this->dragos, self::at('2026-12-19'));
    }

    public function testClosingEndsAOneOffTaskAndAWholeSeries(): void
    {
        $once = $this->task();
        $series = $this->task('2026-12-12', repeat: self::everySaturday());

        $once->close($this->dragos, self::at('2026-12-19'));
        $series->close($this->dragos, self::at('2026-12-19'));

        self::assertTrue($once->isEnded());
        self::assertSame(State::Closed, $once->round()->state());
        self::assertTrue($series->isEnded());
        self::assertSame(['2026-12-12'], self::days($series));
    }
}
