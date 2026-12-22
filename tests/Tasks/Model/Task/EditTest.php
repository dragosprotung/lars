<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Task;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Repeat\DayOfMonth;
use Lares\Tasks\Model\Repeat\Every;
use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Action;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Model\Task\Priority;
use Lares\Tasks\Model\Task\Refused;
use Lares\Tasks\Model\Task\Sharing;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(Task::class)]
#[CoversClass(Round::class)]
final class EditTest extends TaskTestCase
{
    public function testAnEditedTaskIsWhatTheEditorSaved(): void
    {
        $task = $this->task();
        $tag = Tag\Id::generate();

        $task->edit(
            new Definition(
                'Descale the kettle',
                'With **citric acid**.',
                Priority::High,
                [$this->oana, $this->claude],
                Sharing::All,
                [$tag],
                takesDays: 2,
            ),
            $this->oana,
            self::at('2026-12-02'),
        );

        $definition = $task->definition();
        self::assertSame('Descale the kettle', $definition->title);
        self::assertSame('With **citric acid**.', $definition->notes);
        self::assertSame(Priority::High, $definition->priority);
        self::assertSame(Sharing::All, $definition->sharing);
        self::assertTrue($definition->people[1]->equals($this->claude));
        self::assertTrue($definition->tags[0]->equals($tag));
        self::assertSame(2, $definition->takesDays);
        self::assertCount(2, $task->round()->stillToTick());
        self::assertSame('2026-12-17', $task->round()->startBy()?->asString());
    }

    public function testARuleThatStaysTheSameGoesOnCountingFromWhereItDid(): void
    {
        $task = $this->task('2027-01-31', repeat: self::every(1, Unit::Months));
        $task->complete($this->dragos, $this->dragos, self::at('2027-01-31'));

        $task->edit(
            new Definition('Another title', repeat: new Every(1, Unit::Months, Day::of(2027, 2, 28))),
            $this->dragos,
            self::at('2027-02-10'),
        );
        $task->complete($this->dragos, $this->dragos, self::at('2027-02-28'));

        self::assertSame(['2027-01-31', '2027-02-28', '2027-03-31'], self::days($task));
    }

    public function testANewRuleCountsFromTheOpenRoundsDate(): void
    {
        $task = $this->task('2026-12-12', repeat: self::everySaturday());

        $task->edit(
            new Definition('Descale', repeat: self::every(10, Unit::Days)),
            $this->dragos,
            self::at('2026-12-02'),
        );
        $task->complete($this->dragos, $this->dragos, self::at('2026-12-12'));

        self::assertSame(['2026-12-12', '2026-12-22'], self::days($task));

        $task->edit(new Definition('Descale', repeat: new DayOfMonth(1)), $this->dragos, self::at('2026-12-13'));
        $task->complete($this->dragos, $this->dragos, self::at('2026-12-22'));

        self::assertSame(['2026-12-12', '2026-12-22', '2027-01-01'], self::days($task));
    }

    public function testATaskWithoutADateCanNotStartRepeating(): void
    {
        $task = $this->task(day: null);

        $this->expectExceptionObject(Refused::repeatingNeedsADate());

        $task->edit(new Definition('Descale', repeat: self::everySaturday()), $this->dragos, self::at('2026-12-02'));
    }

    public function testAnEditThatChangesNothingWritesNoLine(): void
    {
        $tag = Tag\Id::generate();
        $task = $this->task('2026-12-12', repeat: self::every(2, Unit::Weeks));
        $task->edit(
            new Definition(
                'Descale',
                'With citric acid.',
                people: [$this->dragos],
                tags: [$tag],
                repeat: self::every(2, Unit::Weeks),
            ),
            $this->dragos,
            self::at('2026-12-02'),
        );
        $lines = self::actions($task);

        // The same again, by someone else and with the rule counting from another day: still the same task.
        $task->edit(
            new Definition(
                'Descale',
                'With citric acid.',
                people: [$this->dragos],
                tags: [$tag],
                repeat: new Every(2, Unit::Weeks, Day::of(2020, 1, 1)),
            ),
            $this->oana,
            self::at('2026-12-03'),
        );

        self::assertSame($lines, self::actions($task));

        // One thing different, be it only the order of its people, and it is an edit.
        $task->edit(
            new Definition(
                'Descale',
                'With citric acid.',
                people: [$this->dragos, $this->oana],
                tags: [$tag],
                repeat: self::every(2, Unit::Weeks),
            ),
            $this->oana,
            self::at('2026-12-03'),
        );
        $task->edit(
            new Definition(
                'Descale',
                'With citric acid.',
                people: [$this->oana, $this->dragos],
                tags: [$tag],
                repeat: self::every(2, Unit::Weeks),
            ),
            $this->oana,
            self::at('2026-12-04'),
        );

        self::assertSame([...$lines, Action::Edited, Action::Edited], self::actions($task));
    }
}
