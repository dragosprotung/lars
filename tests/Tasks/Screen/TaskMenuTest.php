<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Screen;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Command\CompleteTask\CompleteTask;
use Lares\Tasks\Command\SetTaskWaiting\SetTaskWaiting;
use Lares\Tasks\Components\TaskMenu;
use Lares\Tasks\Model\Repeat\Every;
use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Projection\Rounds;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;

#[CoversClass(TaskMenu::class)]
final class TaskMenuTest extends ScreenTestCase
{
    public function testTheMenuOffersWhatTheStateAllows(): void
    {
        $client = $this->asDragos();
        $once = $this->add('Paint the fence');
        $repeating = $this->addAs(
            new Definition('Take out the bin', repeat: new Every(1, Unit::Weeks, Day::fromString(self::TODAY))),
        );
        $waiting = $this->add('Return the parcel');
        $done = $this->add('Water the plants');
        $this->send(new SetTaskWaiting($waiting, $this->who('Dragos')));
        $this->send(new CompleteTask($done, $this->who('Dragos'), $this->who('Dragos')));

        self::assertSame(
            [
                'Waiting',
                'Hand to someone',
                'Done, with details',
                'Change the date',
                'Make a copy',
                'Not needed any more',
                'Delete',
            ],
            self::items($this->menu($client, $once)),
        );
        self::assertContains('Skip to the next due date', self::items($this->menu($client, $repeating)));
        self::assertSame('No longer waiting', self::items($this->menu($client, $waiting))[0]);
        self::assertSame(['Open again', 'Make a copy', 'Delete'], self::items($this->menu($client, $done)));
        self::assertSame('More', $this->view($client, $once)->filter('.task-head button')->attr('aria-label'));
    }

    public function testWhatNeedsOnlyAPressIsDoneFromTheList(): void
    {
        $client = $this->asDragos();
        $bin = $this->addAs(
            new Definition('Take out the bin', repeat: new Every(1, Unit::Weeks, Day::fromString(self::TODAY))),
        );
        $parcel = $this->add('Return the parcel');
        $this->send(new SetTaskWaiting($parcel, $this->who('Dragos')));

        $skipped = $this->press($client, $this->menu($client, $bin), 'skip');
        self::assertSame(['tasks:shut', 'Skipped. Back on Mon 28.12.'], Shown::said($skipped));
        self::assertSame(['2026-12-21', '2026-12-28'], self::days($this->task($bin)));
        self::assertSame(State::Skipped, $this->task($bin)->rounds()[0]->state());

        $this->press($client, $this->menu($client, $parcel), 'notWaiting');
        self::assertSame(State::Open, $this->task($parcel)->round()->state());

        $closed = $this->press($client, $this->menu($client, $parcel), 'close');
        self::assertSame(['Closed.', 'tasks:shut'], Shown::said($closed));
        self::assertSame(State::Closed, $this->task($parcel)->round()->state());

        $reopened = $this->press($client, $this->menu($client, $parcel), 'reopen');
        self::assertSame(['Open again.', 'tasks:shut'], Shown::said($reopened));
        self::assertSame(State::Open, $this->task($parcel)->round()->state());

        $refused = $this->press($client, $this->menu($client, $parcel), 'reopen');
        self::assertSame(
            ['That did not work: the task has changed in the meantime.', 'tasks:shut'],
            Shown::said($refused),
        );
    }

    public function testARoundIsHandedToOnePersonAndGivenBack(): void
    {
        $client = $this->asDragos();
        $garage = $this->add('Bring the car to the garage');

        $picker = self::menuIn($this->press($client, $this->menu($client, $garage), '', ['showing' => 'delegate']));
        self::assertSame(
            ['D Dragos', 'O Oana', 'A Adara', 'A Astrid', 'CH Cleaning help'],
            $picker->filter('.pick-one')->each(static fn(Crawler $one): string => $one->text()),
        );
        self::assertCount(0, $picker->filter('button[data-live-action-param="delegate"]:not(.pick-one)'));

        $handed = $this->press($client, $picker, 'delegate', with: ['to' => $this->who('Oana')->asString()]);
        self::assertSame(['Handed over.', 'tasks:shut'], Shown::said($handed));
        self::assertTrue($this->task($garage)->round()->delegate()?->equals($this->who('Oana')));

        $again = self::menuIn($this->press($client, $this->menu($client, $garage), '', ['showing' => 'delegate']));
        self::assertCount(4, $again->filter('.pick-one'));
        self::assertSame(
            'Give it back to its people',
            $again->filter('button[data-live-action-param="delegate"]:not(.pick-one)')->text(),
        );

        $this->press($client, $again, 'delegate');
        self::assertNull($this->task($garage)->round()->delegate());
    }

    public function testACopyIsMadeAndOpenedInTheTasksPlace(): void
    {
        $client = $this->asDragos();
        $fence = $this->add('Paint the fence');

        $answer = $this->press($client, $this->menu($client, $fence), 'copy');

        $rounds = $this->getContainerService(Rounds::class)->open();
        self::assertCount(2, $rounds);
        self::assertContains('Copied. This is the copy.', Shown::said($answer));
        self::assertContains('tasks:open', Shown::said($answer));

        $copy = $rounds[1]->task()->id()->asString();
        self::assertNotSame($fence->asString(), $copy);
        self::assertStringContainsString('\/tasks\/' . $copy, html_entity_decode((string) $answer->getContent()));
    }

    public function testDeletingAsksFirstAndThenTheTaskIsGoneWithItsPlace(): void
    {
        $client = $this->asDragos();
        $fence = $this->add('Paint the fence');

        $sure = self::menuIn($this->press($client, $this->menu($client, $fence), '', ['showing' => 'delete']));
        self::assertSame(
            '“Paint the fence” goes for good, with its steps and its history.',
            $sure->filter('p')->text(),
        );
        self::assertCount(1, $this->getContainerService(Rounds::class)->open());

        $answer = $this->press($client, $sure, 'delete');

        self::assertSame([], $this->getContainerService(Rounds::class)->open());
        self::assertSame(['Deleted.', 'tasks:shut', 'tasks:open'], Shown::said($answer));
        self::assertStringContainsString('"href":"\/tasks"', html_entity_decode((string) $answer->getContent()));

        $client->request('GET', '/tasks/' . $fence->asString());
        self::assertResponseStatusCode($client->getResponse(), 404);
    }

    public function testAPartThatIsNoneShowsTheList(): void
    {
        $client = $this->asDragos();
        $fence = $this->add('Paint the fence');

        $menu = self::menuIn($this->press($client, $this->menu($client, $fence), '', ['showing' => 'nonsense']));

        self::assertCount(7, $menu->filter('.tasks-menu-item'));
        self::assertSame('', $menu->filter('dialog')->attr('data-part'));
    }

    private function menu(KernelBrowser $client, Task\Id $task): Crawler
    {
        return Panel::menu($client->request('GET', '/tasks/' . $task->asString()));
    }

    private static function menuIn(\Symfony\Component\HttpFoundation\Response $answer): Crawler
    {
        return Panel::menu(new Crawler((string) $answer->getContent()));
    }

    /**
     * @return list<string>
     */
    private static function items(Crawler $menu): array
    {
        return $menu->filter('.tasks-menu-item')->each(static fn(Crawler $item): string => $item->text());
    }

    /**
     * @return list<null|string>
     */
    private static function days(Task $task): array
    {
        return \Psl\Vec\map($task->rounds(), static fn(
            \Lares\Tasks\Model\Round $round,
        ): ?string => $round->day()?->asString());
    }
}
