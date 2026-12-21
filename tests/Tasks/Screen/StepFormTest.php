<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Screen;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Command\AddStep\AddStep;
use Lares\Tasks\Command\CompleteTask\CompleteTask;
use Lares\Tasks\Components\Menu\StepForm;
use Lares\Tasks\Form\StepDraft;
use Lares\Tasks\Form\StepDraftType;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Vec;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;

#[CoversClass(StepForm::class)]
#[CoversClass(StepDraft::class)]
#[CoversClass(StepDraftType::class)]
final class StepFormTest extends ScreenTestCase
{
    public function testAStepIsAddedWithATitleAndMaybeAPersonAndADay(): void
    {
        $client = $this->asDragos();
        $phones = $this->add('Free up the phones', '2026-12-30');

        $form = $this->form($client, $phones);
        self::assertSame('Add a step', $form->filter('button[type="submit"]')->text());
        self::assertCount(0, $form->filter('[data-live-action-param="remove"]'));
        self::assertSame('As the task', $form->filter('.pick-one')->first()->text());

        $answer = $this->press($client, $form, 'save', ['step_draft.title' => '  The tablet  ']);
        self::assertSame(['Step added.', 'sheet:done'], Shown::said($answer));

        $this->press($client, $this->form($client, $phones), 'save', [
            'step_draft.title' => 'Oana\'s phone',
            'step_draft.person' => $this->who('Oana')->asString(),
            'step_draft.day' => '2026-12-22',
        ]);

        $steps = $this->task($phones)->round()->steps();
        self::assertSame(['The tablet', 'Oana\'s phone'], self::titles($steps));
        self::assertNull($steps[0]->person());
        self::assertNull($steps[0]->day());
        self::assertTrue($steps[1]->person()?->equals($this->who('Oana')));
        self::assertSame('2026-12-22', $steps[1]->day()?->asString());

        $refused = $this->press($client, $this->form($client, $phones), 'save', ['step_draft.title' => '  ']);
        self::assertSame(422, $refused->getStatusCode());
        self::assertCount(2, $this->task($phones)->round()->steps());
    }

    public function testAStepIsChangedFromWhatItIs(): void
    {
        $client = $this->asDragos();
        $phones = $this->add('Free up the phones', '2026-12-30');
        $step = Step\Id::generate();
        $this->send(new AddStep($phones, $step, 'The tablet', $this->who('Oana'), Day::fromString('2026-12-22')));

        $form = $this->form($client, $phones, $step);
        self::assertSame('The tablet', $form->filter('input[name="step_draft[title]"]')->attr('value'));
        self::assertSame(
            $this->who('Oana')->asString(),
            $form->filter('input[name="step_draft[person]"][checked]')->attr('value'),
        );
        self::assertSame('2026-12-22', $form->filter('input[name="step_draft[day]"]')->attr('value'));
        self::assertSame('Save', $form->filter('button[type="submit"]')->text());

        $answer = $this->press($client, $form, 'save', [
            'step_draft.title' => 'The old tablet',
            'step_draft.person' => '',
            'step_draft.day' => '',
        ]);

        $changed = $this->task($phones)->round()->step($step);
        self::assertSame(['Step changed.', 'sheet:done'], Shown::said($answer));
        self::assertSame('The old tablet', $changed->title());
        self::assertNull($changed->person());
        self::assertNull($changed->day());
    }

    public function testAStepIsMovedUpAndDownWhileItsFormStaysOpenAndRemoved(): void
    {
        $client = $this->asDragos();
        $server = $this->add('Update the server');
        [$notes, $snapshot, $update] = [Step\Id::generate(), Step\Id::generate(), Step\Id::generate()];
        $this->send(new AddStep($server, $notes, 'Read the notes'));
        $this->send(new AddStep($server, $snapshot, 'Take a snapshot'));
        $this->send(new AddStep($server, $update, 'Update'));

        $first = $this->form($client, $server, $notes);
        self::assertNotNull($first->filter('[data-live-action-param="up"]')->attr('disabled'));
        self::assertNull($first->filter('[data-live-action-param="down"]')->attr('disabled'));

        $moved = $this->press($client, $first, 'down');
        self::assertSame(['Step moved.'], Shown::said($moved));
        self::assertSame(
            ['Take a snapshot', 'Read the notes', 'Update'],
            self::titles($this->task($server)->round()->steps()),
        );

        $this->press($client, $first, 'down');
        $this->press($client, $first, 'down');
        self::assertSame(
            ['Take a snapshot', 'Update', 'Read the notes'],
            self::titles($this->task($server)->round()->steps()),
        );

        $this->press($client, $this->form($client, $server, $update), 'up');
        self::assertSame(
            ['Update', 'Take a snapshot', 'Read the notes'],
            self::titles($this->task($server)->round()->steps()),
        );

        $removed = $this->press($client, $this->form($client, $server, $snapshot), 'remove');
        self::assertSame(['Step removed.', 'sheet:done'], Shown::said($removed));
        self::assertSame(['Update', 'Read the notes'], self::titles($this->task($server)->round()->steps()));
    }

    public function testTheViewOffersToChangeAndAddStepsOnlyWhileTheTaskIsOpen(): void
    {
        $client = $this->asDragos();
        $server = $this->add('Update the server');
        $step = Step\Id::generate();
        $this->send(new AddStep($server, $step, 'Read the notes'));

        $view = $this->view($client, $server);
        self::assertSame($step->asString(), $view->filter('.task-step-edit')->attr('data-tasks-step-param'));
        self::assertSame('step', $view->filter('.task-step-add')->attr('data-tasks-showing-param'));
        self::assertCount(1, $this->view($client, $this->add('Water the plants'))->filter('.task-step-add'));

        $this->send(new CompleteTask($server, $this->who('Dragos'), $this->who('Dragos')));
        $ended = $this->view($client, $server);
        self::assertCount(0, $ended->filter('.task-step-edit'));
        self::assertCount(0, $ended->filter('.task-step-add'));
    }

    private function form(KernelBrowser $client, Task\Id $task, ?Step\Id $step = null): Crawler
    {
        $menu = Shown::menu($client->request('GET', '/tasks/' . $task->asString()));
        $shown = $this->press($client, $menu, '', ['showing' => 'step', 'step' => $step?->asString() ?? '']);

        return Shown::form(new Crawler((string) $shown->getContent()), 'StepForm');
    }

    /**
     * @param list<Step> $steps
     *
     * @return list<string>
     */
    private static function titles(array $steps): array
    {
        return Vec\map($steps, static fn(Step $step): string => $step->title());
    }
}
