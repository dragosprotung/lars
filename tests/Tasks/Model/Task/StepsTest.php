<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Task;

use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Refused;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Vec;

#[CoversClass(Task::class)]
#[CoversClass(Round::class)]
#[CoversClass(Step::class)]
final class StepsTest extends TaskTestCase
{
    public function testAStepHasATitleAndMaybeAPersonAndADayOfItsOwn(): void
    {
        $task = $this->task('2026-12-19');

        $task->addStep(Step\Id::generate(), 'My phone');
        $task->addStep(Step\Id::generate(), "Oana's phone", $this->oana, self::day('2026-12-17'));

        [$mine, $hers] = $task->round()->steps();
        self::assertSame('My phone', $mine->title());
        self::assertNull($mine->person());
        self::assertNull($mine->day());
        self::assertSame("Oana's phone", $hers->title());
        self::assertTrue($hers->person()?->equals($this->oana));
        self::assertSame('2026-12-17', $hers->day()?->asString());
    }

    public function testAStepIsTickedForWhoDidItAndTheTickCanBeTakenBack(): void
    {
        $task = $this->task();
        $id = Step\Id::generate();
        $task->addStep($id, 'Clean the filter', $this->claude);

        $task->tickStep($id, $this->claude, $this->dragos, self::at('2026-12-18', '10:00'));

        $step = $task->round()->step($id);
        self::assertTrue($step->isDone());
        self::assertTrue($step->doneBy()?->equals($this->claude));
        self::assertTrue($step->tickedBy()?->equals($this->dragos));
        self::assertSame(self::at('2026-12-18', '10:00')->getSeconds(), $step->doneAt()?->getSeconds());

        $task->untickStep($id, $this->dragos, self::at('2026-12-18', '10:05'));

        self::assertFalse($step->isDone());
        self::assertNull($step->doneBy());
        self::assertNull($step->tickedBy());
        self::assertNull($step->doneAt());
    }

    public function testTheLastStepDoesNotCompleteTheRoundAndOpenStepsDoNotKeepItFromBeingCompleted(): void
    {
        $task = $this->task();
        $one = Step\Id::generate();
        $two = Step\Id::generate();

        self::assertFalse($task->round()->stepsAllDone());

        $task->addStep($one, 'One');
        $task->addStep($two, 'Two');
        $task->tickStep($one, $this->dragos, $this->dragos, self::at('2026-12-18'));
        self::assertFalse($task->round()->stepsAllDone());

        $task->tickStep($two, $this->dragos, $this->dragos, self::at('2026-12-18'));
        self::assertTrue($task->round()->stepsAllDone());
        self::assertSame(State::Open, $task->round()->state());

        $task->untickStep($two, $this->dragos, self::at('2026-12-18'));
        $task->complete($this->dragos, $this->dragos, self::at('2026-12-19'));
        self::assertSame(State::Done, $task->round()->state());
        self::assertFalse($task->round()->stepsAllDone());
    }

    public function testAStepIsChangedRemovedAndPutInAnotherPlace(): void
    {
        $task = $this->task();
        [$one, $two, $three] = [Step\Id::generate(), Step\Id::generate(), Step\Id::generate()];
        $task->addStep($one, 'One');
        $task->addStep($two, 'Two');
        $task->addStep($three, 'Three');
        $task->tickStep($three, $this->dragos, $this->dragos, self::at('2026-12-18'));

        $task->changeStep($two, 'Second', $this->oana, self::day('2026-12-15'));
        $task->arrangeSteps($three, $one);

        self::assertSame(['Three', 'One', 'Second'], self::titles($task->round()));
        self::assertTrue($task->round()->step($two)->person()?->equals($this->oana));
        self::assertSame('2026-12-15', $task->round()->step($two)->day()?->asString());
        self::assertTrue($task->round()->step($three)->isDone());

        $task->removeStep($one);

        self::assertSame(['Three', 'Second'], self::titles($task->round()));
        self::assertSame([0, 1], Vec\map($task->round()->steps(), static fn(Step $step): int => $step->position()));
    }

    public function testAStepRemovedFromTheOpenRoundStaysInTheEndedOnes(): void
    {
        $task = $this->task('2026-12-12', repeat: self::everySaturday());
        $task->addStep(Step\Id::generate(), 'One');
        $task->addStep(Step\Id::generate(), 'Two');
        $task->complete($this->dragos, $this->dragos, self::at('2026-12-12'));

        $task->removeStep($task->round()->steps()[0]->id());
        $task->addStep(Step\Id::generate(), 'Three');
        $task->complete($this->dragos, $this->dragos, self::at('2026-12-19'));

        self::assertSame(
            [['One', 'Two'], ['Two', 'Three'], ['Two', 'Three']],
            Vec\map($task->rounds(), self::titles(...)),
        );
    }

    public function testAStepTheRoundDoesNotHaveIsRefused(): void
    {
        $task = $this->task();

        $this->expectExceptionObject(Refused::noSuchStep());

        $task->tickStep(Step\Id::generate(), $this->dragos, $this->dragos, self::at('2026-12-18'));
    }

    public function testTheStepsOfATaskThatHasEndedStayAsTheyAre(): void
    {
        $task = $this->task();
        $task->close($this->dragos, self::at('2026-12-18'));

        $this->expectExceptionObject(Refused::ended());

        $task->addStep(Step\Id::generate(), 'Too late');
    }
}
