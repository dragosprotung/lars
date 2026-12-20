<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Infrastructure\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Model\Calendar\ClockTime;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Tasks\Infrastructure\Repository\Tasks as TasksRepository;
use Lares\Tasks\Model\Repeat\Every;
use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Action;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Model\Task\Entry;
use Lares\Tasks\Model\Task\Priority;
use Lares\Tasks\Model\Task\Reminders;
use Lares\Tasks\Model\Task\Sharing;
use Lares\Tasks\Repository\Tasks;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\DateTime\Timestamp;
use Psl\Vec;
use Speicher210\FunctionalTestBundle\Test\KernelTestCase;

#[CoversClass(TasksRepository::class)]
final class TasksTest extends KernelTestCase
{
    private Person\Id $dragos;
    private Person\Id $oana;
    private Person\Id $claude;
    private Tag\Id $car;
    private Tag\Id $house;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        [$this->dragos, $this->oana, $this->claude] = [
            Person\Id::generate(),
            Person\Id::generate(),
            Person\Id::generate(),
        ];
        [$this->car, $this->house] = [Tag\Id::generate(), Tag\Id::generate()];
    }

    public function testWhatATaskIsIsReadBackTheSame(): void
    {
        $kept = $this->stored();

        $definition = $kept->definition();
        self::assertSame('Car inspection', $definition->title);
        self::assertSame("Bring the **papers**.\nAnd the second key.", $definition->notes);
        self::assertSame(Priority::Medium, $definition->priority);
        self::assertSame(Sharing::All, $definition->sharing);
        self::assertSame(
            [$this->oana->asString(), $this->dragos->asString()],
            Vec\map($definition->people, static fn(Person\Id $person): string => $person->asString()),
        );
        self::assertSame(
            [$this->house->asString(), $this->car->asString()],
            Vec\map($definition->tags, static fn(Tag\Id $tag): string => $tag->asString()),
        );
        self::assertEquals(
            new Every(24, Unit::Months, Day::of(2026, 12, 1), fromCompletion: true),
            $definition->repeat,
        );
        self::assertSame(5, $definition->takesDays);
        self::assertEquals(
            new Reminders(on: true, atDue: false, daysBefore: 28, daysAfter: 2, atStart: true),
            $kept->reminders(),
        );
        self::assertSame(self::at('2026-11-01', '10:00')->getSeconds(), $kept->createdAt()->getSeconds());
    }

    public function testAnEndedRoundIsReadBackWithItsStepsAndItsTicks(): void
    {
        $first = $this->stored()->rounds()[0];

        self::assertSame('2026-11-30', $first->day()?->asString());
        self::assertSame('08:30', $first->time()?->asString());
        self::assertSame(State::Done, $first->state());
        self::assertSame(self::at('2026-12-02', '18:00')->getSeconds(), $first->endedAt()?->getSeconds());
        self::assertSame(['Book the appointment', 'Wash the car'], self::titles($first));
        self::assertTrue($first->steps()[0]->person()?->equals($this->claude));
        self::assertSame('2026-11-02', $first->steps()[0]->day()?->asString());
        self::assertTrue($first->steps()[0]->doneBy()?->equals($this->claude));
        self::assertTrue($first->steps()[0]->tickedBy()?->equals($this->dragos));
        self::assertSame(self::at('2026-11-02', '09:00')->getSeconds(), $first->steps()[0]->doneAt()?->getSeconds());
        self::assertFalse($first->steps()[1]->isDone());
        self::assertCount(2, $first->ticks());
        self::assertTrue($first->ticks()[1]->person()->equals($this->dragos));
        self::assertTrue($first->ticks()[1]->by()->equals($this->oana));
        self::assertSame('2026-12-01', $first->ticks()[1]->on->asString());
        self::assertSame('Passed', $first->ticks()[1]->note);
    }

    public function testTheOpenRoundIsReadBackAsItWasLeft(): void
    {
        $kept = $this->stored();
        $second = $kept->rounds()[1];

        self::assertSame($second, $kept->round());
        self::assertSame('2028-12-01', $second->day()?->asString());
        self::assertSame('08:30', $second->time()?->asString());
        self::assertSame(State::Waiting, $second->state());
        self::assertSame('Until the new plates are here', $second->reason());
        self::assertSame('2027-01-15', $second->checkAgain()?->asString());
        self::assertTrue($second->delegate()?->equals($this->claude));
        self::assertNull($second->endedAt());
        self::assertSame('2028-11-03', $second->steps()[0]->day()?->asString());
        self::assertSame('2028-11-26', $second->startBy()?->asString());
    }

    public function testTheLogIsReadBackInItsOrder(): void
    {
        $kept = $this->stored();

        self::assertSame(
            [Action::Added, Action::StepDone, Action::Ticked, Action::Done, Action::Delegated, Action::Waiting],
            Vec\map($kept->log(), static fn(Entry $entry): Action => $entry->action),
        );
        self::assertTrue($kept->log()[3]->round()?->equals($kept->rounds()[0]->id()));
        self::assertTrue($kept->log()[3]->by()->equals($this->oana));
        self::assertSame(
            ['person' => $this->dragos->asString(), 'on' => '2026-12-01', 'note' => 'Passed'],
            $kept->log()[3]->details,
        );
        self::assertSame([], $kept->log()[0]->details);
    }

    public function testASeriesFromThe31stIsStillOneWhenEveryRoundIsReadFromTheDatabase(): void
    {
        $dragos = Person\Id::generate();
        $id = Task\Id::generate();
        $this->getContainerService(Tasks::class)->add(
            new Task(
                $id,
                new Definition('Pay the rent', repeat: new Every(1, Unit::Months, Day::of(2000, 1, 1))),
                Day::of(2027, 1, 31),
                null,
                $dragos,
                self::at('2027-01-01', '10:00'),
            ),
        );

        foreach (['2027-01-31', '2027-02-28', '2027-03-31'] as $day) {
            $this->getContainerService(EntityManagerInterface::class)->flush();
            $this->getContainerService(EntityManagerInterface::class)->clear();
            $this->getContainerService(Tasks::class)->get($id)->complete($dragos, $dragos, self::at($day, '10:00'));
        }

        $this->getContainerService(EntityManagerInterface::class)->flush();
        $this->getContainerService(EntityManagerInterface::class)->clear();

        self::assertSame(
            ['2027-01-31', '2027-02-28', '2027-03-31', '2027-04-30'],
            Vec\map(
                $this->getContainerService(Tasks::class)->get($id)->rounds(),
                static fn(Round $round): ?string => $round->day()?->asString(),
            ),
        );
    }

    // A task with everything on it, written to the database and read from it again.
    private function stored(): Task
    {
        $id = Task\Id::generate();
        $step = Step\Id::generate();

        $task = new Task(
            $id,
            new Definition(
                'Car inspection',
                "Bring the **papers**.\nAnd the second key.",
                Priority::Medium,
                [$this->oana, $this->dragos],
                Sharing::All,
                [$this->house, $this->car],
                new Every(24, Unit::Months, Day::of(2000, 1, 1), fromCompletion: true),
                5,
            ),
            Day::of(2026, 11, 30),
            ClockTime::of(8, 30),
            $this->dragos,
            self::at('2026-11-01', '10:00'),
        );
        $task->remind(new Reminders(on: true, atDue: false, daysBefore: 28, daysAfter: 2, atStart: true));
        $task->addStep($step, 'Book the appointment', $this->claude, Day::of(2026, 11, 2));
        $task->addStep(Step\Id::generate(), 'Wash the car');
        $task->tickStep($step, $this->claude, $this->dragos, self::at('2026-11-02', '09:00'));
        $task->complete($this->oana, $this->oana, self::at('2026-11-30', '10:00'));
        $task->complete($this->dragos, $this->oana, self::at('2026-12-02', '18:00'), Day::of(2026, 12, 1), 'Passed');
        $task->delegate($this->claude, $this->dragos, self::at('2026-12-03', '08:00'));
        $task->wait(
            $this->dragos,
            self::at('2026-12-03', '08:05'),
            'Until the new plates are here',
            Day::of(2027, 1, 15),
        );

        $this->getContainerService(Tasks::class)->add($task);
        $this->getContainerService(EntityManagerInterface::class)->flush();
        $this->getContainerService(EntityManagerInterface::class)->clear();

        return $this->getContainerService(Tasks::class)->get($id);
    }

    private static function at(string $day, string $time): Timestamp
    {
        return Day::fromString($day)->at(ClockTime::fromString($time));
    }

    /**
     * @return list<string>
     */
    private static function titles(Round $round): array
    {
        return Vec\map($round->steps(), static fn(Step $step): string => $step->title());
    }
}
