<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Screen;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Colour;
use Lares\Tasks\Command\AddStep\AddStep;
use Lares\Tasks\Command\AddTag\AddTag;
use Lares\Tasks\Command\CompleteTask\CompleteTask;
use Lares\Tasks\Command\DelegateTask\DelegateTask;
use Lares\Tasks\Command\SetTaskWaiting\SetTaskWaiting;
use Lares\Tasks\Command\StartTask\StartTask;
use Lares\Tasks\Components\TaskView;
use Lares\Tasks\Components\TaskView\Facts;
use Lares\Tasks\Components\TaskView\History;
use Lares\Tasks\Components\TaskView\Line;
use Lares\Tasks\Controller\OverviewController;
use Lares\Tasks\Controller\TaskController;
use Lares\Tasks\Model\Repeat\Every;
use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Model\Task\Priority;
use Lares\Tasks\Model\Task\Sharing;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\DomCrawler\Crawler;

#[CoversClass(TaskController::class)]
#[CoversClass(OverviewController::class)]
#[CoversClass(TaskView::class)]
#[CoversClass(Facts::class)]
#[CoversClass(History::class)]
#[CoversClass(Line::class)]
final class TaskViewTest extends ScreenTestCase
{
    public function testATaskHasAnAddressOfItsOwnForSomeoneSignedIn(): void
    {
        $client = $this->getClient();
        $client->request('GET', '/tasks/01940000-0000-7000-8000-00000000abcd');
        self::assertResponseStatusCode($client->getResponse(), 401);

        $client = $this->asDragos();
        $plants = $this->add('Water the plants');

        $page = $client->request('GET', '/tasks/' . $plants->asString() . '?whose=everyone');

        self::assertResponseStatusCode($client->getResponse(), 200);
        self::assertSame('Water the plants', $page->filter('turbo-frame#tasks-task .task-title')->text());
        self::assertSame('Everyone', Shown::list($page)->filter('.tasks-whose-one[aria-pressed="true"]')->text());
        self::assertSame($plants->asString(), Panel::view($page)->attr('data-task'));
        self::assertSame('tasks-task', $page->filter('.task-close')->attr('data-turbo-frame'));

        $client->request('GET', '/tasks/01940000-0000-7000-8000-00000000abcd');
        self::assertResponseStatusCode($client->getResponse(), 404);
        $client->request('GET', '/tasks/not-a-task');
        self::assertResponseStatusCode($client->getResponse(), 404);
    }

    public function testTheListsFrameIsAnsweredWithTheTaskAloneAndWithNothingForTheList(): void
    {
        $client = $this->asDragos();
        $plants = $this->add('Water the plants');
        $asTheFrame = ['HTTP_TURBO_FRAME' => 'tasks-task'];

        $task = $client->request('GET', '/tasks/' . $plants->asString(), server: $asTheFrame);
        self::assertCount(0, $task->filter('.frame-rail'));
        self::assertCount(0, Shown::list($task));
        self::assertSame('Water the plants', $task->filter('turbo-frame#tasks-task .task-title')->text());

        $closed = $client->request('GET', '/tasks', server: $asTheFrame);
        self::assertCount(1, $closed->filter('turbo-frame#tasks-task'));
        self::assertSame('', $closed->filter('turbo-frame#tasks-task')->html());

        $link = $this->overview($client, '?whose=everyone&done=1')->filter('.tasks-row-link');
        self::assertSame('/tasks/' . $plants->asString() . '?whose=everyone&done=1', $link->attr('href'));
        self::assertSame('tasks-task', $link->attr('data-turbo-frame'));
        self::assertSame(
            '/tasks/' . $plants->asString(),
            $this->overview($client)->filter('.tasks-row-link')->attr('href'),
        );
    }

    public function testTheViewSaysWhatTheTaskIs(): void
    {
        $client = $this->asDragos();
        $kitchen = Tag\Id::generate();
        $this->send(new AddTag($kitchen, 'Kitchen', Colour::Amber));
        $phones = $this->addAs(
            new Definition(
                'Free up the phones',
                priority: Priority::Medium,
                people: $this->people('Dragos', 'Oana'),
                sharing: Sharing::All,
                tags: [$kitchen],
                repeat: new Every(3, Unit::Months, Day::fromString('2026-12-23')),
                takesDays: 3,
            ),
            '2026-12-23 18:00',
        );
        $this->send(new CompleteTask($phones, $this->who('Oana'), $this->who('Oana')));

        $view = $this->view($client, $phones);

        self::assertSame(
            [
                'Due' => 'Wednesday 23.12.2026 18:00',
                'Repeats' => 'Every 3 months',
                'People' => 'D Dragos O Oana Done when each of them has done it · Oana has',
                'Tags' => 'Kitchen',
                'Priority' => 'Medium',
                'Length' => 'Takes 3 days · start by Yesterday',
            ],
            Panel::facts($view),
        );
        self::assertCount(0, $view->filter('.task-state'));
        self::assertSame('Done', $view->filter('.task-done')->text());
        self::assertSame('Start', $view->filter('.task-start')->text());
    }

    public function testTheLineAboveTheTitleSaysWhatStateTheRoundIsIn(): void
    {
        $client = $this->asDragos();
        $late = $this->add('Pay the invoice', '2026-12-18');
        $started = $this->add('Paint the fence');
        $waiting = $this->add('Return the parcel');
        $handed = $this->add('Bring the car to the garage', null, []);
        $this->send(new StartTask($started, $this->who('Dragos')));
        $this->send(new SetTaskWaiting($waiting, $this->who('Dragos'), 'For the label', Day::fromString('2026-12-28')));
        $this->send(new DelegateTask($handed, $this->who('Oana'), $this->who('Dragos')));

        self::assertSame('Overdue', $this->view($client, $late)->filter('.task-state')->text());
        self::assertSame('Friday 18.12.2026', Panel::facts($this->view($client, $late))['Due']);
        self::assertCount(1, $this->view($client, $late)->filter('.task-fact[data-late]'));

        $inProgress = $this->view($client, $started);
        self::assertSame('In progress since 21.12.2026 12:00', $inProgress->filter('.task-state')->text());
        self::assertSame('true', $inProgress->filter('.task-start')->attr('aria-pressed'));
        self::assertSame('Started', $inProgress->filter('.task-start')->text());

        $onHold = $this->view($client, $waiting);
        self::assertSame('Waiting', $onHold->filter('.task-state')->text());
        self::assertSame(
            ['For the label', 'Check again: Monday 28.12.2026'],
            $onHold
                ->filter('.task-state + p, .task-state + p + p')
                ->each(static fn(Crawler $line): string => $line->text()),
        );

        $facts = Panel::facts($this->view($client, $handed));
        self::assertSame('No date', $facts['Due']);
        self::assertSame('O Oana Handed to Oana this time', $facts['People']);
    }

    public function testNotesAreMarkdownAndWhatIsTypedAsHtmlStaysText(): void
    {
        $client = $this->asDragos();
        $task = $this->addAs(new Definition(
            'Descale the machine',
            "Use the **blue** bottle.\n\n- twice\n\n<script>alert(1)</script>\n\n[here](javascript:alert(2)) [there](https://example.org)",
        ));

        $notes = $this->view($client, $task)->filter('.task-notes');

        self::assertSame('blue', $notes->filter('strong')->text());
        self::assertSame('twice', $notes->filter('ul li')->text());
        self::assertCount(0, $notes->filter('script'));
        self::assertStringContainsString('<script>alert(1)</script>', $notes->text());
        self::assertSame(['', 'https://example.org'], $notes->filter('a')->extract(['href']));
        self::assertCount(0, $this->view($client, $this->add('Water the plants'))->filter('.task-notes'));
    }

    public function testAStepIsTickedForItsPersonAndOpenedAgainByAnotherPress(): void
    {
        $client = $this->asDragos();
        $phones = $this->add('Free up the phones', '2026-12-30');
        [$hers, $tablet] = [Step\Id::generate(), Step\Id::generate()];
        $this->send(new AddStep($phones, $hers, 'Oana\'s phone', $this->who('Oana'), Day::fromString('2026-12-22')));
        $this->send(new AddStep($phones, $tablet, 'The tablet'));

        $view = $this->view($client, $phones);
        self::assertSame('Steps 0 of 2', $view->filter('.task-eyebrow')->text());
        self::assertSame(
            ['Oana\'s phone', 'The tablet'],
            $view->filter('.task-step-title')->each(static fn(Crawler $title): string => $title->text()),
        );
        self::assertSame('Tomorrow', $view->filter('.task-step .tasks-mark')->text());
        self::assertSame('rose', $view->filter('.task-step .avatar')->attr('data-colour'));

        $ticked = Panel::view(new Crawler((string) $this->press($client, $view, 'step', with: [
            'step' => $hers->asString(),
        ])->getContent()));

        $step = $this->task($phones)->round()->step($hers);
        self::assertTrue($step->doneBy()?->equals($this->who('Oana')));
        self::assertTrue($step->tickedBy()?->equals($this->who('Dragos')));
        self::assertSame('Steps 1 of 2', $ticked->filter('.task-eyebrow')->text());
        self::assertSame(
            'Done by Oana, ticked by Dragos · 21.12.2026 12:00',
            $ticked->filter('.task-step[data-done] .task-step-by')->text(),
        );

        $this->press($client, $ticked, 'step', with: ['step' => $hers->asString()]);
        self::assertFalse($this->task($phones)->round()->step($hers)->isDone());

        $this->press($client, $ticked, 'step', with: ['step' => 'no-such-step']);
        self::assertFalse($this->task($phones)->round()->step($tablet)->isDone());
    }

    public function testStartIsPressedAndPressedAgain(): void
    {
        $client = $this->asDragos();
        $fence = $this->add('Paint the fence');
        $view = $this->view($client, $fence);

        $this->press($client, $view, 'start');
        self::assertSame('in-progress', $this->task($fence)->round()->state()->value);

        $this->press($client, $view, 'start');
        self::assertSame('open', $this->task($fence)->round()->state()->value);
    }

    public function testTheHistoryIsTheLogInWordsNewestFirst(): void
    {
        $client = $this->asDragos();
        $backups = $this->add('Check the backups', people: ['Claude']);
        $step = Step\Id::generate();
        $this->send(new AddStep($backups, $step, 'Read the log'));
        $view = $this->view($client, $backups);
        $this->press($client, $view, 'start');
        $this->press($client, $view, 'step', with: ['step' => $step->asString()]);
        $this->send(
            new SetTaskWaiting($backups, $this->who('Dragos'), 'For the nightly run', Day::fromString('2026-12-22')),
        );
        $this->send(
            new CompleteTask(
                $backups,
                $this->who('Claude'),
                $this->who('Dragos'),
                Day::fromString('2026-12-20'),
                'All green',
            ),
        );

        $history = Panel::view(new Crawler((string) $this->press($client, $view, '', [
            'tab' => 'history',
        ])->getContent()));
        $lines = $history->filter('.task-history > li')->each(static fn(Crawler $line): string => $line->text());

        self::assertSame(
            [
                'Dragos ticked it for Claude. Done on Sunday 20.12.2026 All green 21.12.2026 12:00',
                'Dragos set it to waiting. For the nightly run Check again: Tuesday 22.12.2026 21.12.2026 12:00',
                'Dragos ticked the step “Read the log” for Claude. 21.12.2026 12:00',
                'Dragos started it. 21.12.2026 12:00',
                'Dragos added the task. 21.12.2026 12:00',
            ],
            $lines,
        );
        self::assertSame('true', $history->filter('.task-tab')->eq(1)->attr('aria-selected'));
        self::assertCount(0, $history->filter('.task-facts'));
    }
}
