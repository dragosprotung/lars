<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Schedule;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Lares\Core\Command\AllowNotifications\AllowNotifications;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Device;
use Lares\Core\Model\Device\Subscription;
use Lares\Core\Notification\Notifier;
use Lares\Core\Notification\Outcome;
use Lares\Tasks\Command\AddStep\AddStep;
use Lares\Tasks\Command\SetReminders\SetReminders;
use Lares\Tasks\Command\SetTaskWaiting\SetTaskWaiting;
use Lares\Tasks\Infrastructure\Console\Remind;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Model\Task\Reminders;
use Lares\Tasks\Schedule\Notices;
use Lares\Tasks\Schedule\SendReminders;
use Lares\Tests\Core\Notification\StandInSender;
use Lares\Tests\Tasks\Screen\ScreenTestCase;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Dict;
use Psl\Str;
use Psl\Vec;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Style\SymfonyStyle;

#[CoversClass(SendReminders::class)]
#[CoversClass(Notices::class)]
#[CoversClass(Notifier::class)]
#[CoversClass(Remind::class)]
final class SendRemindersTest extends ScreenTestCase
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        StandInSender::reset();
        self::mockTime('2026-12-01 12:00:00 Europe/Berlin');
    }

    public function testAReminderGoesOnceToEveryDeviceOfItsPersonThatTakesThem(): void
    {
        $this->taking('dragos', 'His phone');
        $this->taking('dragos', 'His laptop');
        $this->anotherDeviceOf('dragos', 'An old tablet');
        $this->taking('oana', 'Her phone');
        $oven = $this->reminding($this->add('Clean the oven', '2026-12-21 18:00'));

        self::assertSame(0, $this->runAt('17:59'));
        self::assertSame(2, $this->runAt('18:00'));

        self::assertSame(
            ['https://fcm.googleapis.com/fcm/send/his-laptop', 'https://fcm.googleapis.com/fcm/send/his-phone'],
            Vec\sort(Vec\map(StandInSender::$sent, static fn(array $one): string => $one[0]->endpoint)),
        );
        $notice = StandInSender::$sent[0][1];
        self::assertSame('Clean the oven', $notice->title);
        self::assertSame('Due now, at 18:00.', $notice->text);
        self::assertSame('/tasks/' . $oven->asString(), $notice->address);
        self::assertSame('task-' . $oven->asString(), $notice->tag);

        self::assertSame(0, $this->runAt('18:01'));
        self::assertCount(2, StandInSender::$sent);
    }

    public function testWhatIsAnyonesRemindsEveryoneWhoSignsInEachInTheirLanguage(): void
    {
        $this->taking('dragos', 'His phone');
        $this->taking('oana', 'Her phone');
        $this->getContainerService(Connection::class)->executeStatement(
            "UPDATE core_person SET language = 'de' WHERE account = 'oana'",
        );
        $this->reminding(
            $this->add('Water the plants', '2026-12-23', people: []),
            new Reminders(on: true, atDue: false, daysBefore: 2),
        );

        self::assertSame(2, $this->runAt('09:00'));
        self::assertSame(
            [
                'https://fcm.googleapis.com/fcm/send/her-phone' => 'In 2 Tagen fällig: Mittwoch 23.12.2026.',
                'https://fcm.googleapis.com/fcm/send/his-phone' => 'Due in 2 days: Wednesday 23.12.2026.',
            ],
            self::textsByDevice(),
        );
    }

    public function testEveryKindOfReminderHasItsWords(): void
    {
        $this->taking('dragos', 'His phone');
        $this->reminding(
            $this->add('Tax return', '2026-12-20 09:00'),
            new Reminders(on: true, atDue: false, daysAfter: 1),
        );
        $this->reminding(
            $this->addAs(
                new Definition('Paint the fence', people: $this->people('Dragos'), takesDays: 3),
                '2026-12-24',
            ),
            new Reminders(on: true, atDue: false, atStart: true),
        );
        $parcel = $this->reminding($this->add('Send the parcel', '2026-12-30'));
        $this->send(new SetTaskWaiting($parcel, $this->who('Dragos'), 'For the label', Day::fromString(self::TODAY)));
        $hedge = $this->reminding($this->add('Cut the hedge', '2026-12-28'));
        $this->send(new AddStep($hedge, Step\Id::generate(), 'Sharpen the shears', null, Day::fromString(self::TODAY)));
        $this->reminding($this->add('Take out the bins'));

        self::assertSame(5, $this->runAt('09:00'));
        self::assertEqualsCanonicalizing(
            [
                'Tax return: Still to do. It was due yesterday: Sunday 20.12.2026 09:00.',
                'Paint the fence: Time to start. It is due Thursday 24.12.2026.',
                'Send the parcel: Look at it again today. It waits: For the label',
                'Sharpen the shears: A step of “Cut the hedge”, for today.',
                'Take out the bins: Due today.',
            ],
            Vec\map(StandInSender::$sent, static fn(array $one): string => $one[1]->title . ': ' . $one[1]->text),
        );
    }

    public function testABrowserThatIsNoLongerKnownIsDroppedAndTheOthersStillGetIt(): void
    {
        $gone = $this->taking('dragos', 'His phone');
        $this->reminding($this->add('Clean the oven', '2026-12-21 18:00'));
        StandInSender::$outcome = Outcome::Gone;

        self::assertSame(0, $this->runAt('18:00'));
        self::assertCount(1, StandInSender::$sent);
        self::assertNull($this->getContainerService(
            Connection::class,
        )->fetchOne('SELECT push_endpoint FROM core_device WHERE id = ?', [$gone->asString()]));

        // It was said, as far as Lares can tell: the reminder is not owed again to a device that takes none.
        StandInSender::reset();
        self::assertSame(0, $this->runAt('18:01'));
        self::assertSame([], StandInSender::$sent);
    }

    public function testATaskWithItsRemindersOffSaysNothingAndTheCommandSaysHowManyWent(): void
    {
        $this->taking('dragos', 'His phone');
        $this->reminding($this->add('Clean the oven', '2026-12-21 18:00'), new Reminders(on: false));
        $this->add('Clean the hob', '2026-12-21 18:00');
        self::mockTime('2026-12-21 18:00:00 Europe/Berlin');
        $output = new BufferedOutput();

        $command = new Remind($this->getContainerService(SendReminders::class));

        self::assertSame(Command::SUCCESS, $command(new SymfonyStyle(new ArrayInput([]), $output)));
        self::assertStringContainsString('1 sent.', $output->fetch());
        self::assertSame(
            ['Clean the hob'],
            Vec\map(StandInSender::$sent, static fn(array $one): string => $one[1]->title),
        );
    }

    // The job as the worker runs it, at that time on the test's day, on a memory that holds nothing from before.
    private function runAt(string $time): int
    {
        self::mockTime(self::TODAY . ' ' . $time . ':00 Europe/Berlin');
        $this->getContainerService(EntityManagerInterface::class)->clear();

        return $this->getContainerService(SendReminders::class)();
    }

    private function reminding(Task\Id $task, ?Reminders $reminders = null): Task\Id
    {
        $this->send(new SetReminders($task, $reminders ?? new Reminders(on: true)));

        return $task;
    }

    /**
     * A device of theirs that takes notifications, at an address named after it.
     *
     * @param non-empty-string $name
     */
    private function taking(string $account, string $name): Device\Id
    {
        $id = $this->anotherDeviceOf($account, $name);
        $this->send(
            new AllowNotifications(
                $this->person($account)->id(),
                $id,
                Subscription::of(
                    'https://fcm.googleapis.com/fcm/send/'
                        . Str\lowercase(Str\replace($name, needle: ' ', replacement: '-')),
                    StandInSender::KEY,
                    'tBHItJI5svbpez7KI4CCXg',
                ),
            ),
        );

        return $id;
    }

    /**
     * @return array<string, string> What each device was told, by its address.
     */
    private static function textsByDevice(): array
    {
        return Dict\sort_by_key(Dict\pull(
            StandInSender::$sent,
            static fn(array $one): string => $one[1]->text,
            static fn(array $one): string => $one[0]->endpoint,
        ));
    }
}
