<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Screen;

use Lares\Core\Components\Avatar;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Colour;
use Lares\Tasks\Command\AddStep\AddStep;
use Lares\Tasks\Command\AddTag\AddTag;
use Lares\Tasks\Command\CompleteTask\CompleteTask;
use Lares\Tasks\Command\StartTask\StartTask;
use Lares\Tasks\Components\Overview;
use Lares\Tasks\Components\Overview\Mark;
use Lares\Tasks\Components\Overview\Wording;
use Lares\Tasks\Controller\OverviewController;
use Lares\Tasks\Model\Repeat\Every;
use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Model\Task\Priority;
use Lares\Tasks\Model\Task\Sharing;
use Lares\Tasks\Navigation;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\DomCrawler\Crawler;

#[CoversClass(OverviewController::class)]
#[CoversClass(Overview::class)]
#[CoversClass(Wording::class)]
#[CoversClass(Mark::class)]
#[CoversClass(Navigation::class)]
#[CoversClass(Avatar::class)]
final class OverviewTest extends ScreenTestCase
{
    public function testTasksIsOnlyForSomeoneSignedInWhoThenFindsItInTheFrame(): void
    {
        $client = $this->getClient();

        $client->request('GET', '/tasks');
        self::assertResponseStatusCode($client->getResponse(), 401);
        self::assertCount(0, $client->request('GET', '/')->filter('.frame-rail a[href="/tasks"]'));

        $client = $this->asDragos();
        $page = $client->request('GET', '/tasks');

        self::assertResponseStatusCode($client->getResponse(), 200);
        self::assertSame('Tasks', $page->filter('h1')->text());
        self::assertSame('/tasks', $page->filter('.frame-rail a[aria-current="page"]')->attr('href'));
        self::assertSame('Nothing to do.', $page->filter('.tasks-none')->text());
        self::assertSame('delay(60000)|$render', Shown::list($page)->attr('data-poll'));
        self::assertSame('tasks-add', $page->filter('.frame-foot button')->attr('data-frame-sheet-param'));
        self::assertCount(1, $page->filter('dialog#tasks-add [data-live-name-value="Tasks:Components:QuickAdd"]'));
        self::assertCount(1, $client->request('GET', '/')->filter('.frame-rail a[href="/tasks"]'));
    }

    public function testWhatIsToDoIsListedByWhenForTheOneWhoLooksAndCounted(): void
    {
        $client = $this->asDragos();
        $this->add('Water the plants');
        $this->add('Take out the bin', self::TODAY . ' 18:00', people: []);
        $this->add('Change the linen', people: ['Oana']);
        $this->add('Pay the invoice', '2026-12-18');
        $this->add('Sort the cellar', null);
        $this->send(new StartTask($this->add('Paint the fence', '2026-12-30'), $this->who('Dragos')));

        $list = $this->overview($client);

        self::assertSame(['in-progress', 'overdue', 'today', 'no-date'], Shown::groups($list));
        self::assertSame(['Take out the bin', 'Water the plants'], Shown::rows($list, 'today'));
        self::assertSame('Today 2', $list->filter('[data-group="today"] .tasks-group-head')->text());
        self::assertSame('true', $list->filter('.tasks-whose-one')->first()->attr('aria-pressed'));
        self::assertCount(1, $list->filter('[data-group="overdue"] .tasks-row[data-late]'));
    }

    public function testTheAddressSaysWhoseTasksAreListed(): void
    {
        $client = $this->asDragos();
        $this->add('Water the plants');
        $this->add('Take out the bin', people: []);
        $this->add('Change the linen', people: ['Oana']);
        $oana = $this->who('Oana')->asString();

        $everyone = $this->overview($client, '?whose=everyone');
        self::assertSame(['Change the linen', 'Take out the bin', 'Water the plants'], Shown::rows($everyone, 'today'));
        self::assertSame('Everyone', $everyone->filter('.tasks-whose-one[aria-pressed="true"]')->text());

        $hers = $this->overview($client, '?whose=' . $oana);
        self::assertSame(['Change the linen'], Shown::rows($hers, 'today'));
        self::assertSame('O Oana', $hers->filter('.tasks-whose-one[aria-pressed="true"]')->text());

        $unknown = $this->overview($client, '?whose=01940000-0000-7000-8000-00000000abcd');
        self::assertSame(['Take out the bin', 'Water the plants'], Shown::rows($unknown, 'today'));
        self::assertSame('Mine', $unknown->filter('.tasks-whose-one[aria-pressed="true"]')->text());
    }

    public function testARowSaysWhatThereIsToKnowAboutItInSmall(): void
    {
        $client = $this->asDragos();
        $kitchen = Tag\Id::generate();
        $this->send(new AddTag($kitchen, 'Kitchen', Colour::Amber));
        $phones = $this->addAs(
            new Definition(
                'Free up the phones',
                priority: Priority::High,
                people: $this->people('Dragos', 'Oana'),
                sharing: Sharing::All,
                tags: [$kitchen],
                repeat: new Every(3, Unit::Months, Day::fromString('2026-12-23')),
            ),
            '2026-12-23 18:00',
        );
        $this->send(new AddStep($phones, Step\Id::generate(), 'The tablet'));
        $this->send(new CompleteTask($phones, $this->who('Oana'), $this->who('Oana')));
        $this->add('Take out the bin', self::TODAY . ' 08:00', people: []);
        $this->add('Bake the bread', '2026-12-22');

        $list = $this->overview($client);

        self::assertSame(
            ['Wed 23.12. 18:00', 'Repeats', '0/1', 'High', '1 of 2 done', 'Kitchen'],
            Shown::marks($list, 'Free up the phones'),
        );
        self::assertSame(['08:00'], Shown::marks($list, 'Take out the bin'));
        self::assertSame([], Shown::marks($list, 'Bake the bread'));
        self::assertSame('late', $list->filter('[data-group="today"] .tasks-mark')->attr('data-kind'));
        self::assertSame('amber', $list->filter('.tasks-tag-dot')->attr('data-colour'));
        self::assertSame(
            ['blue', 'rose'],
            $list->filter('[data-group="this-week"] .avatars .avatar')->extract(['data-colour']),
        );
        self::assertCount(1, $list->filter('[data-group="today"] .tasks-anyone'));
        self::assertCount(0, $list->filter('[data-group="tomorrow"] .avatar'));
    }

    public function testAStepWithADayOfItsOwnIsListedBesideItsTask(): void
    {
        $client = $this->asDragos();
        $inspection = $this->add('Car inspection', '2027-01-18');
        $this->send(
            new AddStep($inspection, Step\Id::generate(), 'Book the appointment', null, Day::fromString(self::TODAY)),
        );

        $list = $this->overview($client);

        self::assertSame(['Book the appointment Car inspection'], Shown::rows($list, 'today'));
        self::assertNotNull($list->filter('[data-group="today"] .tasks-check')->attr('data-live-step-param'));
    }

    public function testWhatWasDoneTodayIsListedOnlyWhenAskedFor(): void
    {
        $client = $this->asDragos();
        $plants = $this->addAs(
            new Definition(
                'Water the plants',
                people: $this->people('Dragos'),
                repeat: new Every(1, Unit::Weeks, Day::fromString(self::TODAY)),
            ),
        );
        $this->send(new CompleteTask($plants, $this->who('Dragos'), $this->who('Dragos')));

        self::assertSame(['next-week'], Shown::groups($this->overview($client)));

        $withDone = $this->overview($client, '?done=1');

        self::assertSame(['today', 'next-week'], Shown::groups($withDone));
        self::assertCount(1, $withDone->filter('[data-group="today"] .tasks-row[data-done]'));
        self::assertSame(
            ['Back on Mon 28.12.'],
            Shown::marks($withDone->filter('[data-group="today"]'), 'Water the plants'),
        );
        self::assertSame('Today 0', $withDone->filter('[data-group="today"] .tasks-group-head')->text());
        self::assertCount(0, $withDone->filter('[data-group="today"] button.tasks-check'));
    }

    public function testWhatLiesFurtherOffIsALinePerMonthThatUnfolds(): void
    {
        $client = $this->asDragos();
        $this->add('Renew the insurance', '2027-03-02');
        $this->add('Renew the passport', '2028-05-01');

        $list = $this->overview($client);
        $parts = $list->filter('.tasks-part')->each(static fn(Crawler $part): string => $part->text());

        self::assertSame(['March 2027 1', '2028 1'], $parts);
        self::assertSame([], Shown::rows($list, 'later'));

        $unfolded = Shown::answered($this->press($client, $list, 'unfold', with: ['part' => '2027-3']));

        self::assertSame(['Renew the insurance'], Shown::rows($unfolded, 'later'));
        self::assertSame('true', $unfolded->filter('.tasks-part')->first()->attr('aria-expanded'));
        self::assertSame([], Shown::rows(Shown::answered($this->press($client, $unfolded, 'unfold', with: [
            'part' => '2027-3',
        ])), 'later'));
    }

    public function testTheListSpeaksTheReadersLanguage(): void
    {
        $client = $this->asDragos();
        $this->add('Water the plants', '2026-12-26');

        $list = Shown::list($client->request('GET', '/tasks', server: ['HTTP_ACCEPT_LANGUAGE' => 'de']));

        self::assertSame('Diese Woche 1', $list->filter('.tasks-group-head')->text());
        self::assertSame(['Sa. 26.12.'], Shown::marks($list, 'Water the plants'));
        self::assertSame('Meine', $list->filter('.tasks-whose-one')->first()->text());
    }
}
