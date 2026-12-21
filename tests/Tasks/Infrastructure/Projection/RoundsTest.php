<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Infrastructure\Projection;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Colour;
use Lares\Tasks\Command\AddStep\AddStep;
use Lares\Tasks\Command\AddTag\AddTag;
use Lares\Tasks\Command\CloseTask\CloseTask;
use Lares\Tasks\Command\CompleteTask\CompleteTask;
use Lares\Tasks\Command\SetTaskWaiting\SetTaskWaiting;
use Lares\Tasks\Command\StartTask\StartTask;
use Lares\Tasks\Infrastructure\Projection\Rounds;
use Lares\Tasks\Infrastructure\Projection\Tags;
use Lares\Tasks\Model\Repeat\Weekdays;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Model\Task\Sharing;
use Lares\Tests\Tasks\Command\CommandTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\DateTime\Weekday;
use Psl\Str;
use Psl\Vec;

#[CoversClass(Rounds::class)]
#[CoversClass(Tags::class)]
final class RoundsTest extends CommandTestCase
{
    public function testWhatIsOpenIsEveryRoundThatHasNotEndedWithItsStepsAndTicks(): void
    {
        self::itIs('2026-12-12');

        $open = $this->add();
        $started = $this->add();
        $waiting = $this->add();
        $shared = $this->add(sharing: Sharing::All);
        $done = $this->add();
        $closed = $this->add();
        $this->send(new AddStep($open, Step\Id::generate(), 'Buy the descaler'));
        $this->send(new AddStep($open, Step\Id::generate(), 'Run it twice'));
        $this->send(new StartTask($started, $this->dragos));
        $this->send(new SetTaskWaiting($waiting, $this->dragos));
        $this->send(new CompleteTask($shared, $this->oana, $this->oana));
        $this->send(new CompleteTask($done, $this->dragos, $this->dragos));
        $this->send(new CloseTask($closed, $this->dragos));

        $rounds = $this->getContainerService(Rounds::class)->open();
        $byTask = static fn(string $task): Round => (
            Vec\filter(
                $rounds,
                static fn(Round $round): bool => $round->task()->id()->asString() === $task,
            )[0] ?? self::fail('That task has no open round.')
        );

        self::assertCount(4, $rounds);
        self::assertSame(State::InProgress, $byTask($started->asString())->state());
        self::assertSame(State::Waiting, $byTask($waiting->asString())->state());
        self::assertSame(
            ['Buy the descaler', 'Run it twice'],
            Vec\map($byTask($open->asString())->steps(), static fn(Step $step): string => $step->title()),
        );
        self::assertCount(1, $byTask($shared->asString())->ticks());
        self::assertSame('Descale the coffee maker', $byTask($open->asString())->task()->definition()->title);
    }

    public function testTheNextRoundOfARepeatingTaskIsOpenAndTheOneBeforeIsNot(): void
    {
        self::itIs('2026-12-12');
        $task = $this->add(repeat: new Weekdays(Weekday::Saturday));
        $this->send(new CompleteTask($task, $this->dragos, $this->dragos));

        $rounds = $this->getContainerService(Rounds::class)->open();

        self::assertSame(
            ['2026-12-19'],
            Vec\map($rounds, static fn(Round $round): ?string => $round->day()?->asString()),
        );
    }

    public function testWhatWasDoneOnADayIsCountedByTheHousesMidnight(): void
    {
        $tasks = [];

        foreach (['2026-12-11 23:59', '2026-12-12 00:00', '2026-12-12 23:59', '2026-12-13 00:00'] as $moment) {
            [$day, $time] = Str\split($moment, delimiter: ' ');
            self::itIs($day, $time);
            $tasks[$moment] = $this->add(day: '2026-12-10');
            $this->send(new CompleteTask($tasks[$moment], $this->dragos, $this->dragos));
        }

        self::itIs('2026-12-12');
        $closed = $this->add();
        $this->send(new CloseTask($closed, $this->dragos));

        $done = $this->getContainerService(Rounds::class)->doneOn(Day::fromString('2026-12-12'));

        self::assertSame(
            [$tasks['2026-12-12 00:00']->asString(), $tasks['2026-12-12 23:59']->asString()],
            Vec\map($done, static fn(Round $round): string => $round->task()->id()->asString()),
        );
    }

    public function testTheTagsAreListedByName(): void
    {
        $this->send(new AddTag(Tag\Id::generate(), 'Kitchen', Colour::Amber));
        $this->send(new AddTag(Tag\Id::generate(), 'Car', Colour::Blue));

        self::assertSame(
            ['Car', 'Kitchen'],
            Vec\map($this->getContainerService(Tags::class)->all(), static fn(Tag $tag): string => $tag->name()),
        );
    }
}
