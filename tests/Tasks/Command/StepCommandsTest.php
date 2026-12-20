<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Command;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Command\AddStep\AddStep;
use Lares\Tasks\Command\AddStep\AddStepHandler;
use Lares\Tasks\Command\ArrangeSteps\ArrangeSteps;
use Lares\Tasks\Command\ArrangeSteps\ArrangeStepsHandler;
use Lares\Tasks\Command\ChangeStep\ChangeStep;
use Lares\Tasks\Command\ChangeStep\ChangeStepHandler;
use Lares\Tasks\Command\CompleteTask\CompleteTask;
use Lares\Tasks\Command\RemoveStep\RemoveStep;
use Lares\Tasks\Command\RemoveStep\RemoveStepHandler;
use Lares\Tasks\Command\TickStep\TickStep;
use Lares\Tasks\Command\TickStep\TickStepHandler;
use Lares\Tasks\Command\UntickStep\UntickStep;
use Lares\Tasks\Command\UntickStep\UntickStepHandler;
use Lares\Tasks\Model\Repeat\Weekdays;
use Lares\Tasks\Model\Step;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\DateTime\Weekday;
use Psl\Vec;

#[CoversClass(AddStepHandler::class)]
#[CoversClass(ChangeStepHandler::class)]
#[CoversClass(RemoveStepHandler::class)]
#[CoversClass(ArrangeStepsHandler::class)]
#[CoversClass(TickStepHandler::class)]
#[CoversClass(UntickStepHandler::class)]
final class StepCommandsTest extends CommandTestCase
{
    public function testStepsAreAddedChangedOrderedAndRemoved(): void
    {
        self::itIs('2026-12-01');
        $id = $this->add();
        [$one, $two, $three] = [Step\Id::generate(), Step\Id::generate(), Step\Id::generate()];

        $this->send(new AddStep($id, $one, 'One'));
        $this->send(new AddStep($id, $two, 'Two', $this->oana, Day::of(2026, 12, 10)));
        $this->send(new AddStep($id, $three, 'Three'));
        self::assertSame(['One', 'Two', 'Three'], $this->titles($id));

        $this->send(new ChangeStep($id, $one, 'First', $this->claude, Day::of(2026, 12, 9)));
        $this->send(new ArrangeSteps($id, [$three, $one]));
        self::assertSame(['Three', 'First', 'Two'], $this->titles($id));

        $first = $this->task($id)->round()->step($one);
        self::assertTrue($first->person()?->equals($this->claude));
        self::assertSame('2026-12-09', $first->day()?->asString());
        self::assertTrue($this->task($id)->round()->step($two)->person()?->equals($this->oana));

        $this->send(new RemoveStep($id, $three));
        self::assertSame(['First', 'Two'], $this->titles($id));
        self::assertSame(2, $this->rows('tasks_step'));
    }

    public function testAStepIsTickedAndTheTickTakenBack(): void
    {
        self::itIs('2026-12-01');
        $id = $this->add();
        $step = Step\Id::generate();
        $this->send(new AddStep($id, $step, 'Buy the tablets'));

        $now = self::itIs('2026-12-05', '10:00');
        $this->send(new TickStep($id, $step, $this->claude, $this->oana));

        $kept = $this->task($id)->round()->step($step);
        self::assertTrue($kept->doneBy()?->equals($this->claude));
        self::assertTrue($kept->tickedBy()?->equals($this->oana));
        self::assertSame($now->getSeconds(), $kept->doneAt()?->getSeconds());
        self::assertTrue($this->task($id)->round()->stepsAllDone());

        $this->send(new UntickStep($id, $step, $this->oana));

        self::assertFalse($this->task($id)->round()->step($step)->isDone());
    }

    public function testTheNextRoundsStepsAreKeptWithTheirDaysCountedBack(): void
    {
        self::itIs('2026-12-01');
        $id = $this->add('2026-12-12', new Weekdays(Weekday::Saturday));
        $step = Step\Id::generate();
        $this->send(new AddStep($id, $step, 'Buy the tablets', $this->oana, Day::of(2026, 12, 10)));
        $this->send(new TickStep($id, $step, $this->oana, $this->oana));

        self::itIs('2026-12-12');
        $this->send(new CompleteTask($id, $this->dragos, $this->dragos));

        [$ended, $open] = $this->task($id)->rounds();
        self::assertTrue($ended->steps()[0]->isDone());
        self::assertFalse($open->steps()[0]->isDone());
        self::assertSame('2026-12-17', $open->steps()[0]->day()?->asString());
        self::assertTrue($open->steps()[0]->person()?->equals($this->oana));
    }

    /**
     * @return list<string>
     */
    private function titles(\Lares\Tasks\Model\Task\Id $id): array
    {
        return Vec\map($this->task($id)->round()->steps(), static fn(Step $step): string => $step->title());
    }
}
