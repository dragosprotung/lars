<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Task;

use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Action;
use Lares\Tasks\Model\Task\Reminders;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(Task::class)]
#[CoversClass(Round::class)]
final class CloneTest extends TaskTestCase
{
    public function testACloneIsTheSameTaskWithOneFreshRoundAndNoHistory(): void
    {
        $task = $this->task('2027-01-31 18:00', self::every(1, Unit::Months), [$this->dragos, $this->oana]);
        $task->remind(new Reminders(on: true, daysBefore: 3));
        $step = Step\Id::generate();
        $task->addStep($step, 'Buy the tablets', $this->oana, self::day('2027-01-29'));
        $task->tickStep($step, $this->oana, $this->oana, self::at('2027-01-29'));
        $task->complete($this->dragos, $this->dragos, self::at('2027-01-31'));
        $id = Task\Id::generate();

        $clone = $task->cloneAs($id, $this->oana, self::at('2027-02-05'));

        self::assertTrue($clone->id()->equals($id));
        self::assertSame('Descale the coffee maker', $clone->definition()->title);
        self::assertCount(2, $clone->people());
        self::assertSame(['2027-02-28'], self::days($clone));
        self::assertSame('18:00', $clone->round()->time()?->asString());
        self::assertSame(State::Open, $clone->round()->state());
        self::assertSame(3, $clone->reminders()->daysBefore);
        self::assertFalse($clone->round()->steps()[0]->isDone());
        self::assertSame('2027-02-26', $clone->round()->steps()[0]->day()?->asString());
        self::assertSame([Action::Cloned], self::actions($clone));
        self::assertSame(['from' => $task->id()->asString()], $clone->log()[0]->details);
        self::assertNull($clone->log()[0]->round());

        $clone->complete($this->oana, $this->oana, self::at('2027-02-28'));

        self::assertSame(['2027-02-28', '2027-03-31'], self::days($clone));
        self::assertSame(['2027-01-31', '2027-02-28'], self::days($task));
    }
}
