<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Command;

use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Command\CompleteTask\CompleteTask;
use Lares\Tasks\Command\EditTask\EditTask;
use Lares\Tasks\Command\EditTask\EditTaskHandler;
use Lares\Tasks\Model\Repeat\Every;
use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Action;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Model\Task\Entry;
use Lares\Tasks\Model\Task\Refused;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Vec;

#[CoversClass(EditTaskHandler::class)]
final class EditTaskTest extends CommandTestCase
{
    public function testWithTheSameDateOnlyTheTaskIsChanged(): void
    {
        self::itIs('2026-12-01');
        $id = $this->add('2026-12-12');

        $this->send(
            new EditTask($id, new Definition('Descale the kettle'), Day::fromString('2026-12-12'), null, $this->oana),
        );

        $task = $this->task($id);
        self::assertSame('Descale the kettle', $task->definition()->title);
        self::assertSame('2026-12-12', $task->round()->day()?->asString());
        self::assertSame([Action::Added, Action::Edited], self::actions($id, $this));
    }

    public function testANewDateAndTimeAreSetWithTheRest(): void
    {
        self::itIs('2026-12-01');
        $id = $this->add('2026-12-12');

        $this->send(
            new EditTask(
                $id,
                new Definition('Descale the kettle'),
                Day::fromString('2026-12-19'),
                ClockTime::of(18, 0),
                $this->oana,
            ),
        );

        $task = $this->task($id);
        self::assertSame('2026-12-19', $task->round()->day()?->asString());
        self::assertSame('18:00', $task->round()->time()?->asString());
        self::assertSame([Action::Added, Action::Rescheduled, Action::Edited], self::actions($id, $this));
    }

    public function testATaskWithoutADateGetsOneAndARuleInOneGo(): void
    {
        self::itIs('2026-12-01');
        $id = $this->add(null);
        $weekly = new Every(1, Unit::Weeks, Day::fromString('2026-12-12'));

        $this->send(
            new EditTask(
                $id,
                new Definition('Descale', repeat: $weekly),
                Day::fromString('2026-12-12'),
                null,
                $this->dragos,
            ),
        );
        $this->send(new CompleteTask($id, $this->dragos, $this->dragos));

        self::assertSame(['2026-12-12', '2026-12-19'], self::days($this->task($id)));
    }

    public function testATaskLosesItsDateAndItsRuleInOneGo(): void
    {
        self::itIs('2026-12-01');
        $id = $this->add('2026-12-12', new Every(1, Unit::Weeks, Day::fromString('2026-12-12')));

        $this->send(new EditTask($id, new Definition('Descale'), null, null, $this->dragos));

        $task = $this->task($id);
        self::assertNull($task->round()->day());
        self::assertFalse($task->repeats());
    }

    public function testWhatDoesNotFitIsRefusedAndNothingOfItIsKept(): void
    {
        self::itIs('2026-12-01');
        $weekly = new Every(1, Unit::Weeks, Day::fromString('2026-12-12'));
        $id = $this->add('2026-12-12', $weekly);

        try {
            $this->send(
                new EditTask($id, new Definition('Descale the kettle', repeat: $weekly), null, null, $this->dragos),
            );
            self::fail('A task that repeats was left without a date.');
        } catch (Refused) {
            $this->clearWhatIsHeld();
        }

        $task = $this->task($id);
        self::assertSame('Descale the coffee maker', $task->definition()->title);
        self::assertSame('2026-12-12', $task->round()->day()?->asString());
        self::assertSame([Action::Added], self::actions($id, $this));
    }

    public function testATaskThatHasEndedIsChangedAndKeepsTheDateItEndedWith(): void
    {
        self::itIs('2026-12-01');
        $id = $this->add('2026-12-12');
        $this->send(new CompleteTask($id, $this->dragos, $this->dragos));

        $this->send(
            new EditTask($id, new Definition('Descale the kettle'), Day::fromString('2026-12-24'), null, $this->dragos),
        );

        $task = $this->task($id);
        self::assertSame('Descale the kettle', $task->definition()->title);
        self::assertSame('2026-12-12', $task->round()->day()?->asString());
        self::assertTrue($task->isEnded());
    }

    /**
     * @return list<Action>
     */
    private static function actions(Task\Id $id, self $test): array
    {
        return Vec\map($test->task($id)->log(), static fn(Entry $entry): Action => $entry->action);
    }
}
