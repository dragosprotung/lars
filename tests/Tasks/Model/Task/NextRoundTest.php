<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Task;

use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Task;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(Task::class)]
#[CoversClass(Round::class)]
final class NextRoundTest extends TaskTestCase
{
    public function testAOneOffTaskThatIsDoneHasEndedAndNothingFollows(): void
    {
        $task = $this->task();

        $task->complete($this->dragos, $this->dragos, self::at('2026-12-19'));

        self::assertTrue($task->isEnded());
        self::assertSame(['2026-12-19'], self::days($task));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function saturdays(): iterable
    {
        yield 'on its day' => ['2026-12-12', '2026-12-19'];
        yield 'a day early: the Saturday after its own' => ['2026-12-11', '2026-12-19'];
        yield 'four days late' => ['2026-12-16', '2026-12-19'];
        yield 'a week late, on the next Saturday: that one is left out too' => ['2026-12-19', '2026-12-26'];
        yield 'three weeks late: what was missed is left out' => ['2026-12-30', '2027-01-02'];
    }

    #[DataProvider('saturdays')]
    public function testOnAScheduleTheNextRoundIsTheFirstDateAfterItsOwnAndAfterToday(
        string $doneOn,
        string $next,
    ): void {
        $task = $this->task('2026-12-12 18:00', self::everySaturday());

        $task->complete($this->dragos, $this->dragos, self::at($doneOn));

        self::assertSame(['2026-12-12', $next], self::days($task));
        self::assertSame(State::Done, $task->rounds()[0]->state());
        self::assertSame(State::Open, $task->round()->state());
        self::assertSame('18:00', $task->round()->time()?->asString());
        self::assertFalse($task->isEnded());
    }

    public function testOnAScheduleADayInThePastDoesNotBringBackWhatWasMissed(): void
    {
        $task = $this->task('2026-12-05', repeat: self::everySaturday());

        $task->complete($this->dragos, $this->dragos, self::at('2026-12-20'), self::day('2026-12-08'));

        self::assertSame(['2026-12-05', '2026-12-26'], self::days($task));
        self::assertFalse($task->round()->isOverdue(self::at('2026-12-20')));
    }

    public function testEveryMonthFromThe31stComesBackToThe31st(): void
    {
        $task = $this->task('2027-01-31', repeat: self::every(1, Unit::Months));

        $task->complete($this->dragos, $this->dragos, self::at('2027-01-31'));
        $task->complete($this->dragos, $this->dragos, self::at('2027-02-28'));
        $task->complete($this->dragos, $this->dragos, self::at('2027-03-31'));

        self::assertSame(['2027-01-31', '2027-02-28', '2027-03-31', '2027-04-30'], self::days($task));
    }

    /**
     * @return iterable<string, array{string, null|string, string}>
     */
    public static function completions(): iterable
    {
        yield 'on its day' => ['2026-12-01', null, '2027-02-01'];
        yield 'nine days late: from the day it was done' => ['2026-12-10', null, '2027-02-10'];
        yield 'ten days early: from the day it was done' => ['2026-11-21', null, '2027-01-21'];
        yield 'ticked today for a day in the past' => ['2026-12-20', '2026-12-05', '2027-02-05'];
    }

    #[DataProvider('completions')]
    public function testCountedFromCompletionTheNextRoundIsTheDayItWasDonePlusTheInterval(
        string $tickedOn,
        ?string $doneOn,
        string $next,
    ): void {
        $task = $this->task('2026-12-01', repeat: self::every(2, Unit::Months, fromCompletion: true));

        $task->complete(
            $this->dragos,
            $this->dragos,
            self::at($tickedOn),
            $doneOn === null ? null : self::day($doneOn),
        );

        self::assertSame(['2026-12-01', $next], self::days($task));
    }

    public function testCountedFromCompletionARoundCanBeBornOverdueAndTheOneAfterCountsOn(): void
    {
        $task = $this->task('2026-08-01', repeat: self::every(2, Unit::Months, fromCompletion: true));

        $task->complete($this->dragos, $this->dragos, self::at('2026-12-20'), self::day('2026-09-10'));

        self::assertSame(['2026-08-01', '2026-11-10'], self::days($task));
        self::assertTrue($task->round()->isOverdue(self::at('2026-12-20')));

        $task->complete($this->dragos, $this->dragos, self::at('2026-12-20'));

        self::assertSame(['2026-08-01', '2026-11-10', '2027-02-20'], self::days($task));
    }
}
