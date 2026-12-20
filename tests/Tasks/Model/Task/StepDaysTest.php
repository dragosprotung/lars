<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Task;

use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Definition;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Vec;

#[CoversClass(Task::class)]
#[CoversClass(Round::class)]
#[CoversClass(Step::class)]
final class StepDaysTest extends TaskTestCase
{
    public function testOnAOneOffTaskAStepKeepsTheDayThatWasPicked(): void
    {
        $task = $this->task('2026-12-19');
        $task->addStep(Step\Id::generate(), 'Book the appointment', day: self::day('2026-12-10'));

        $task->reschedule(self::day('2027-01-15'), null, $this->dragos, self::at('2026-12-05'));

        self::assertSame('2026-12-10', $task->round()->steps()[0]->day()?->asString());
    }

    public function testOnATaskWithoutADateAStepCanStillHaveADay(): void
    {
        $task = $this->task(day: null);

        $task->addStep(Step\Id::generate(), 'Ask for an offer', day: self::day('2026-12-10'));

        self::assertSame('2026-12-10', $task->round()->steps()[0]->day()?->asString());
    }

    public function testOnARepeatingTaskAStepsDayIsCountedBackFromEachRoundsDate(): void
    {
        $task = $this->task('2027-03-01', repeat: self::every(1, Unit::Years));
        $task->addStep(Step\Id::generate(), 'Book the appointment', $this->oana, self::day('2027-02-01'));

        $task->reschedule(self::day('2027-03-10'), null, $this->dragos, self::at('2026-12-05'));
        self::assertSame('2027-02-10', $task->round()->steps()[0]->day()?->asString());

        $task->complete($this->dragos, $this->dragos, self::at('2027-03-10'));
        self::assertSame(['2027-03-10', '2028-03-10'], self::days($task));
        self::assertSame('2028-02-11', $task->round()->steps()[0]->day()?->asString());
    }

    public function testEveryRoundStartsWithTheSameStepsAllOpenAndAnEndedRoundKeepsItsTicks(): void
    {
        $task = $this->task('2026-12-12', repeat: self::everySaturday());
        $first = Step\Id::generate();
        $task->addStep($first, 'My phone', $this->dragos);
        $task->addStep(Step\Id::generate(), "Oana's phone", $this->oana);
        $task->tickStep($first, $this->dragos, $this->dragos, self::at('2026-12-12'));

        $task->complete($this->dragos, $this->dragos, self::at('2026-12-12'));

        [$ended, $open] = $task->rounds();
        self::assertSame(['My phone', "Oana's phone"], self::titles($open));
        self::assertSame([false, false], Vec\map($open->steps(), static fn(Step $step): bool => $step->isDone()));
        self::assertTrue($open->steps()[1]->person()?->equals($this->oana));
        self::assertSame([true, false], Vec\map($ended->steps(), static fn(Step $step): bool => $step->isDone()));
        self::assertFalse($open->steps()[0]->id()->equals($first));
    }

    public function testWhenATaskStartsOrStopsRepeatingItsStepsKeepTheirDays(): void
    {
        $task = $this->task('2026-12-19');
        $task->addStep(Step\Id::generate(), 'Buy the tablets', day: self::day('2026-12-17'));

        $task->edit(
            new Definition('Descale', people: [$this->dragos], repeat: self::everySaturday()),
            $this->dragos,
            self::at('2026-12-02'),
        );
        self::assertSame('2026-12-17', $task->round()->steps()[0]->day()?->asString());

        $task->complete($this->dragos, $this->dragos, self::at('2026-12-19'));
        self::assertSame('2026-12-24', $task->round()->steps()[0]->day()?->asString());

        $task->edit(new Definition('Descale', people: [$this->dragos]), $this->dragos, self::at('2026-12-20'));
        $task->reschedule(self::day('2027-01-30'), null, $this->dragos, self::at('2026-12-20'));
        self::assertSame('2026-12-24', $task->round()->steps()[0]->day()?->asString());
    }
}
