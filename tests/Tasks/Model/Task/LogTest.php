<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Task;

use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Action;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Model\Task\Entry;
use Lares\Tasks\Model\Task\Sharing;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Iter;

#[CoversClass(Task::class)]
#[CoversClass(Entry::class)]
final class LogTest extends TaskTestCase
{
    public function testEveryActionIsALineWithWhoAndWhenInTheOrderTheyHappened(): void
    {
        $task = $this->task('2026-12-12 18:00', self::everySaturday(), [$this->dragos, $this->oana], Sharing::All);
        $first = $task->round()->id();
        $step = Step\Id::generate();
        $task->addStep($step, 'Buy the tablets');

        $task->edit(self::withNotes($task->definition()), $this->oana, self::at('2026-12-02'));
        $task->reschedule(self::day('2026-12-13'), null, $this->oana, self::at('2026-12-03'));
        $task->start($this->dragos, self::at('2026-12-04'));
        $task->wait($this->dragos, self::at('2026-12-05'), 'No tablets left', self::day('2026-12-08'));
        $task->putBack($this->dragos, self::at('2026-12-06'));
        $task->delegate($this->claude, $this->oana, self::at('2026-12-07'));
        $task->delegate(null, $this->oana, self::at('2026-12-08'));
        $task->tickStep($step, $this->claude, $this->dragos, self::at('2026-12-09'));
        $task->untickStep($step, $this->dragos, self::at('2026-12-10'));
        $task->complete($this->oana, $this->dragos, self::at('2026-12-11'), self::day('2026-12-10'), 'Half of it');
        $task->takeBack($this->oana, $this->oana, self::at('2026-12-12'));
        $task->complete($this->oana, $this->oana, self::at('2026-12-13'));
        $task->complete($this->dragos, $this->dragos, self::at('2026-12-14'));
        $task->skip($this->dragos, self::at('2026-12-15'));
        $task->close($this->oana, self::at('2026-12-16'));
        $task->reopen($this->oana, self::at('2026-12-17'));

        self::assertSame(
            [
                Action::Added,
                Action::Edited,
                Action::Rescheduled,
                Action::Started,
                Action::Waiting,
                Action::PutBack,
                Action::Delegated,
                Action::Delegated,
                Action::StepDone,
                Action::StepTakenBack,
                Action::Ticked,
                Action::TickTakenBack,
                Action::Ticked,
                Action::Done,
                Action::Skipped,
                Action::Closed,
                Action::Reopened,
            ],
            self::actions($task),
        );

        $log = $task->log();

        self::assertNull($log[0]->round());
        self::assertTrue($log[0]->by()->equals($this->dragos));
        self::assertSame(self::at('2026-12-01')->getSeconds(), $log[0]->at()->getSeconds());
        self::assertSame($task, $log[0]->task());

        self::assertNull($log[1]->round());
        self::assertTrue($log[1]->by()->equals($this->oana));

        self::assertTrue($log[2]->round()?->equals($first));
        self::assertSame(['from' => '2026-12-12 18:00', 'to' => '2026-12-13'], $log[2]->details);
        self::assertSame(self::at('2026-12-03')->getSeconds(), $log[2]->at()->getSeconds());

        self::assertSame([], $log[3]->details);
        self::assertSame(['reason' => 'No tablets left', 'checkAgain' => '2026-12-08'], $log[4]->details);
        self::assertSame(['to' => $this->claude->asString()], $log[6]->details);
        self::assertSame(['from' => $this->claude->asString()], $log[7]->details);
        self::assertSame(['step' => 'Buy the tablets', 'person' => $this->claude->asString()], $log[8]->details);
        self::assertSame(['step' => 'Buy the tablets'], $log[9]->details);
        self::assertSame(
            ['person' => $this->oana->asString(), 'on' => '2026-12-10', 'note' => 'Half of it'],
            $log[10]->details,
        );
        self::assertTrue($log[10]->by()->equals($this->dragos));
        self::assertSame(['person' => $this->oana->asString()], $log[11]->details);
        self::assertSame(['person' => $this->dragos->asString(), 'on' => '2026-12-14'], $log[13]->details);

        // Done was the first round's last line; what came after is about the rounds that followed.
        self::assertTrue($log[13]->round()?->equals($first));
        self::assertTrue($log[14]->round()?->equals($task->rounds()[1]->id()));
        self::assertTrue($log[15]->round()?->equals($task->rounds()[2]->id()));
        self::assertTrue($log[16]->round()?->equals($task->rounds()[2]->id()));
    }

    public function testWhatChangesNothingWritesNoLine(): void
    {
        $task = $this->task();
        $step = Step\Id::generate();
        $task->addStep($step, 'One');

        $task->putBack($this->dragos, self::at('2026-12-02'));
        $task->start($this->dragos, self::at('2026-12-02'));
        $task->start($this->dragos, self::at('2026-12-03'));
        $task->untickStep($step, $this->dragos, self::at('2026-12-03'));
        $task->tickStep($step, $this->dragos, $this->dragos, self::at('2026-12-03'));
        $task->tickStep($step, $this->oana, $this->oana, self::at('2026-12-04'));
        $task->changeStep($step, 'Still one');

        self::assertSame([Action::Added, Action::Started, Action::StepDone], self::actions($task));
        self::assertSame(self::at('2026-12-02')->getSeconds(), $task->round()->startedAt()?->getSeconds());
        self::assertTrue($task->round()->step($step)->doneBy()?->equals($this->dragos));
    }

    public function testAnEditKeepsTheLog(): void
    {
        $task = $this->task();

        $task->edit(new Definition('Another title'), $this->oana, self::at('2026-12-02'));

        self::assertSame(2, Iter\count($task->log()));
    }

    // The same task with something changed, so that saving it is an edit.
    private static function withNotes(Definition $was): Definition
    {
        return new Definition(
            $was->title,
            'Two tablets.',
            $was->priority,
            $was->people,
            $was->sharing,
            $was->tags,
            $was->repeat,
        );
    }
}
