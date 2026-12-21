<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Screen;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Command\AddStep\AddStep;
use Lares\Tasks\Command\CompleteTask\CompleteTask;
use Lares\Tasks\Components\TaskView;
use Lares\Tasks\Model\Repeat\Every;
use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Model\Task\Sharing;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Response;

#[CoversClass(TaskView::class)]
final class TaskDoneTest extends ScreenTestCase
{
    public function testDoneCompletesTheTaskWhichThenHasNoButtonsLeft(): void
    {
        $client = $this->asDragos();
        $plants = $this->add('Water the plants');

        $answer = $this->press($client, $this->view($client, $plants), 'done');
        $view = self::viewIn($answer);

        self::assertSame(State::Done, $this->task($plants)->round()->state());
        self::assertSame(['Done.'], Shown::said($answer));
        self::assertSame('Done · 21.12.2026 12:00', $view->filter('.task-state')->text());
        self::assertCount(0, $view->filter('.task-actions'));
        self::assertStringContainsString('tasks:changed', (string) $answer->getContent());

        $again = $this->press($client, $view, 'done');
        self::assertSame(['That did not work: the task has changed in the meantime.'], Shown::said($again));
    }

    public function testAfterARepeatingTaskIsDoneTheViewShowsTheRoundThatFollows(): void
    {
        $client = $this->asDragos();
        $bin = $this->addAs(
            new Definition('Take out the bin', repeat: new Every(1, Unit::Weeks, Day::fromString(self::TODAY))),
        );

        $answer = $this->press($client, $this->view($client, $bin), 'done');
        $view = self::viewIn($answer);

        self::assertSame(['Done. Back on Mon 28.12.'], Shown::said($answer));
        self::assertSame('Monday 28.12.2026', Shown::facts($view)['Due']);
        self::assertSame('Done', $view->filter('.task-done')->text());
        self::assertCount(0, $view->filter('.task-state'));
    }

    public function testWithStepsStillOpenDoneAsksFirst(): void
    {
        $client = $this->asDragos();
        $inspection = $this->add('Car inspection');
        [$book, $papers] = [Step\Id::generate(), Step\Id::generate()];
        $this->send(new AddStep($inspection, $book, 'Book the appointment'));
        $this->send(new AddStep($inspection, $papers, 'Find the papers'));

        $asked = self::viewIn($this->press($client, $this->view($client, $inspection), 'done'));

        self::assertSame(State::Open, $this->task($inspection)->round()->state());
        self::assertSame('2 steps are still open.', $asked->filter('.task-question')->text());
        self::assertSame('Complete anyway', $asked->filter('.task-done')->text());

        $left = self::viewIn($this->press($client, $asked, 'leave'));
        self::assertCount(0, $left->filter('.task-question'));
        self::assertSame('Done', $left->filter('.task-done')->text());

        $this->press($client, $asked, 'done');
        self::assertSame(State::Done, $this->task($inspection)->round()->state());
    }

    public function testOnceEveryStepIsTickedTheViewSaysSoAndDoneNoLongerAsks(): void
    {
        $client = $this->asDragos();
        $inspection = $this->add('Car inspection');
        $book = Step\Id::generate();
        $this->send(new AddStep($inspection, $book, 'Book the appointment'));

        $ticked = self::viewIn($this->press($client, $this->view($client, $inspection), 'step', with: [
            'step' => $book->asString(),
        ]));

        self::assertSame('All steps are done.', $ticked->filter('.task-question')->text());
        self::assertSame(State::Open, $this->task($inspection)->round()->state());

        $this->press($client, $ticked, 'done');
        self::assertSame(State::Done, $this->task($inspection)->round()->state());
    }

    public function testDoneOnWhatIsSeveralOthersAsksWhoDidIt(): void
    {
        $client = $this->asDragos();
        $cards = $this->add('Post the cards', people: ['Adara', 'Astrid']);

        $asked = self::viewIn($this->press($client, $this->view($client, $cards), 'done'));

        self::assertSame(State::Open, $this->task($cards)->round()->state());
        self::assertSame('Who did it?', $asked->filter('.task-question')->text());
        self::assertSame(
            ['A Adara', 'A Astrid', 'D Dragos'],
            $asked->filter('.task-actions .pick-one')->each(static fn(Crawler $one): string => $one->text()),
        );

        $this->press($client, $asked, 'done', with: ['who' => $this->who('Adara')->asString()]);

        $tick = $this->task($cards)->round()->ticks()[0];
        self::assertTrue($tick->person()->equals($this->who('Adara')));
        self::assertTrue($tick->by()->equals($this->who('Dragos')));
    }

    public function testWhatEachHasToDoShowsOnesOwnPartAsDoneAndTakesItBack(): void
    {
        $client = $this->asDragos();
        $phones = $this->addAs(
            new Definition('Free up the phones', people: $this->people('Dragos', 'Oana'), sharing: Sharing::All),
        );

        $answer = $this->press($client, $this->view($client, $phones), 'done');
        $mine = self::viewIn($answer);

        self::assertSame(['Ticked. Still open for Oana.'], Shown::said($answer));
        self::assertSame('Your part is done', $mine->filter('.task-done')->text());
        self::assertSame('true', $mine->filter('.task-done')->attr('aria-pressed'));
        self::assertStringContainsString('Dragos has', Shown::facts($mine)['People']);

        $back = self::viewIn($this->press($client, $mine, 'takeBack'));

        self::assertSame([], $this->task($phones)->round()->ticks());
        self::assertSame('Done', $back->filter('.task-done')->text());
    }

    public function testWhatSomeoneElseDidInTheMeantimeIsSaidAndShown(): void
    {
        $client = $this->asDragos();
        $plants = $this->add('Water the plants', people: []);
        $view = $this->view($client, $plants);

        $this->send(new CompleteTask($plants, $this->who('Oana'), $this->who('Oana')));
        $answer = $this->press($client, $view, 'start');

        self::assertSame(['That did not work: the task has changed in the meantime.'], Shown::said($answer));
        self::assertSame('Done · 21.12.2026 12:00', self::viewIn($answer)->filter('.task-state')->text());
        self::assertCount(1, $this->task($plants)->round()->ticks());
    }

    public function testATickInTheListLeadsToItsTask(): void
    {
        $client = $this->asDragos();
        $plants = $this->add('Water the plants');

        $answer = $this->press($client, $this->overview($client), 'tick', with: ['task' => $plants->asString()]);

        self::assertStringContainsString(
            '\/tasks\/' . $plants->asString(),
            html_entity_decode((string) $answer->getContent()),
        );
        self::assertStringContainsString('"label":"Open"', html_entity_decode((string) $answer->getContent()));

        $bin = $this->add('Take out the bin', people: []);
        $everyones = $this->press($client, $this->overview($client, '?whose=everyone'), 'tick', with: [
            'task' => $bin->asString(),
        ]);

        self::assertStringContainsString(
            '\/tasks\/' . $bin->asString() . '?whose=everyone',
            html_entity_decode((string) $everyones->getContent()),
        );
    }

    private static function viewIn(Response $answer): Crawler
    {
        return Shown::view(new Crawler((string) $answer->getContent()));
    }
}
