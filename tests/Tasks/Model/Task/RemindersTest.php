<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Model\Task;

use Lares\Core\Model\House;
use Lares\Tasks\Model\Reminder;
use Lares\Tasks\Model\Repeat;
use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Round;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Reminders;
use Lares\Tasks\Model\Task\Sharing;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Vec;

#[CoversClass(Reminder::class)]
#[CoversClass(Round::class)]
#[CoversClass(Task::class)]
#[CoversClass(House::class)]
final class RemindersTest extends RemindersTestCase
{
    public function testATaskRemindsWhenItIsDueUnlessThatIsSwitchedOff(): void
    {
        $task = $this->task('2026-12-19 18:00');

        self::assertSame(['due 19.12.2026 18:00'], self::said($task, '2026-12-01', '2027-01-01'));

        $task->remind(new Reminders(on: false, daysBefore: 3));

        self::assertSame([], self::said($task, '2026-12-01', '2027-01-01'));
    }

    public function testItRemindsWhenItIsDueAtItsOwnTime(): void
    {
        $task = $this->reminding($this->task('2026-12-19 18:00'));

        self::assertSame([], Reminder::of($task->round(), self::at('2026-12-01'), self::at('2026-12-19', '17:59')));
        self::assertSame(
            ['due 19.12.2026 18:00'],
            Vec\map(
                Reminder::of($task->round(), self::at('2026-12-19', '17:59'), self::at('2026-12-19', '18:00')),
                self::written(...),
            ),
        );
        // Not again: what lies at the first of the two moments was said the time before.
        self::assertSame([], Reminder::of($task->round(), self::at('2026-12-19', '18:00'), self::at('2026-12-20')));
    }

    public function testADayWithoutATimeRemindsInTheMorningAndNoDayNotAtAll(): void
    {
        self::assertSame(
            ['due 19.12.2026 09:00'],
            self::said($this->reminding($this->task('2026-12-19')), '2026-12-01', '2027-01-01'),
        );
        self::assertSame([], self::said($this->reminding($this->task(null)), '2026-12-01', '2027-01-01'));
    }

    public function testEverySettingIsAReminderOfItsOwnTheEarliestFirst(): void
    {
        $task = $this->reminding(
            $this->task('2026-12-19 18:00', takesDays: 5),
            new Reminders(on: true, atDue: true, daysBefore: 3, daysAfter: 2, atStart: true),
        );

        self::assertSame(
            ['start 14.12.2026 09:00', 'before 16.12.2026 18:00', 'due 19.12.2026 18:00', 'after 21.12.2026 18:00'],
            self::said($task, '2026-12-01', '2027-01-01'),
        );

        $task->remind(new Reminders(on: true, atDue: false, daysBefore: 28));
        self::assertSame(['before 21.11.2026 18:00'], self::said($task, '2026-11-01', '2027-01-01'));

        // Without "takes long" there is no day to start, whatever the switch says.
        $plain = $this->reminding($this->task('2026-12-19'), new Reminders(on: true, atDue: false, atStart: true));
        self::assertSame([], self::said($plain, '2026-12-01', '2027-01-01'));
    }

    public function testARoundThatHasEndedSaysNothingAndTheNextOneSpeaksForItself(): void
    {
        $task = $this->reminding($this->task('2026-12-19 18:00', repeat: self::every(1, Unit::Weeks)));
        $task->complete($this->dragos, $this->dragos, self::at('2026-12-19', '17:00'));

        self::assertSame(['due 26.12.2026 18:00'], self::said($task, '2026-12-01', '2027-01-01'));

        $once = $this->reminding($this->task('2026-12-19 18:00'));
        $once->close($this->dragos, self::at('2026-12-10'));
        self::assertSame([], self::said($once, '2026-12-01', '2027-01-01'));
    }

    public function testAWaitingRoundIsSilentButForTheDayToLookAgain(): void
    {
        $task = $this->reminding($this->task('2026-12-19 18:00'), new Reminders(on: true, daysBefore: 3));
        $task->wait($this->dragos, self::at('2026-12-10'), 'For the part');

        self::assertSame([], self::said($task, '2026-12-01', '2027-01-01'));

        $task->wait($this->dragos, self::at('2026-12-10'), 'For the part', self::day('2026-12-17'));
        self::assertSame(['check-again 17.12.2026 09:00'], self::said($task, '2026-12-01', '2027-01-01'));

        $task->putBack($this->dragos, self::at('2026-12-11'));
        self::assertSame(
            ['before 16.12.2026 18:00', 'due 19.12.2026 18:00'],
            self::said($task, '2026-12-01', '2027-01-01'),
        );
    }

    public function testItIsForThePeopleOfTheRound(): void
    {
        $mine = $this->reminding($this->task('2026-12-19'));
        $anyones = $this->reminding($this->task('2026-12-19', people: []));
        $handed = $this->reminding($this->task('2026-12-19'));
        $handed->delegate($this->oana, $this->dragos, self::at('2026-12-02'));
        $each = $this->reminding($this->task(
            '2026-12-19',
            people: [$this->dragos, $this->oana],
            sharing: Sharing::All,
        ));
        $each->complete($this->oana, $this->oana, self::at('2026-12-18'));

        self::assertSame([$this->dragos->asString()], self::whom($mine));
        // Nobody in particular: whoever sends it makes that everyone who can be reached.
        self::assertSame([], self::whom($anyones));
        self::assertSame([$this->oana->asString()], self::whom($handed));
        // She has done her part, so only he is still reminded.
        self::assertSame([$this->dragos->asString()], self::whom($each));
    }

    public function testAStepWithADayOfItsOwnRemindsItsPersonThatMorning(): void
    {
        $task = $this->reminding($this->task('2026-12-19 18:00'), new Reminders(on: true, atDue: false));
        $task->addStep($hers = Step\Id::generate(), 'Buy the descaler', $this->oana, self::day('2026-12-16'));
        $task->addStep($anyones = Step\Id::generate(), 'Rinse twice', null, self::day('2026-12-18'));
        $task->addStep(Step\Id::generate(), 'Without a day');
        $task->addStep($done = Step\Id::generate(), 'Done already', null, self::day('2026-12-17'));
        $task->tickStep($done, $this->dragos, $this->dragos, self::at('2026-12-10'));

        $reminders = Reminder::of($task->round(), self::at('2026-12-01'), self::at('2027-01-01'));

        self::assertSame(['step 16.12.2026 09:00', 'step 18.12.2026 09:00'], Vec\map($reminders, self::written(...)));
        self::assertSame(
            [[$hers->asString(), [$this->oana->asString()]], [$anyones->asString(), [$this->dragos->asString()]]],
            Vec\map($reminders, static fn(Reminder $one): array => [
                $one->step?->id()->asString(),
                self::ids($one->people),
            ]),
        );
        self::assertNull($reminders[0]->time());
    }

    /**
     * @return list<string> What the round says after one day's noon and up to another's.
     */
    private static function said(Task $task, string $after, string $until): array
    {
        return Vec\map(Reminder::of($task->round(), self::at($after), self::at($until)), self::written(...));
    }

    /**
     * @return list<string> Whom the one reminder of a task is for.
     */
    private static function whom(Task $task): array
    {
        $reminders = Reminder::of($task->round(), self::at('2026-12-01'), self::at('2027-01-01'));

        return self::ids($reminders[0]->people ?? self::fail('It says nothing.'));
    }
}
