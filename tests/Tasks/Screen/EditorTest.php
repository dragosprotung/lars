<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Screen;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Colour;
use Lares\Tasks\Command\AddTag\AddTag;
use Lares\Tasks\Command\CompleteTask\CompleteTask;
use Lares\Tasks\Components\Editor;
use Lares\Tasks\Components\TaskView\Repeats;
use Lares\Tasks\Controller\EditorController;
use Lares\Tasks\Form\RepeatDraftType;
use Lares\Tasks\Form\RepeatKind;
use Lares\Tasks\Form\TaskDraft;
use Lares\Tasks\Form\TaskDraftType;
use Lares\Tasks\Model\Repeat\Every;
use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Action;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Model\Task\Entry;
use Lares\Tasks\Model\Task\Priority;
use Lares\Tasks\Model\Task\Sharing;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Vec;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;

#[CoversClass(EditorController::class)]
#[CoversClass(Editor::class)]
#[CoversClass(TaskDraft::class)]
#[CoversClass(TaskDraftType::class)]
#[CoversClass(RepeatDraftType::class)]
#[CoversClass(RepeatKind::class)]
final class EditorTest extends ScreenTestCase
{
    public function testTheEditorHasAnAddressForANewTaskAndForOneThatIsThere(): void
    {
        $client = $this->getClient();
        $client->request('GET', '/tasks/new');
        self::assertResponseStatusCode($client->getResponse(), 401);

        $client = $this->asDragos();
        $plants = $this->add('Water the plants');

        $new = $client->request('GET', '/tasks/new');
        self::assertSame('New task', $new->filter('turbo-frame#tasks-task .task-title')->text());
        self::assertCount(1, Shown::list($new));

        $edit = $client->request('GET', '/tasks/' . $plants->asString() . '/edit', server: [
            'HTTP_TURBO_FRAME' => 'tasks-task',
        ]);
        self::assertSame('Water the plants', $edit->filter('input[name="task_draft[title]"]')->attr('value'));
        self::assertCount(0, Shown::list($edit));
        self::assertSame('/tasks/' . $plants->asString(), $edit->filter('.task-close')->attr('href'));

        self::assertSame(
            '/tasks/' . $plants->asString() . '/edit',
            $this->view($client, $plants)->filter('.task-edit')->attr('href'),
        );

        $client->request('GET', '/tasks/01940000-0000-7000-8000-00000000abcd/edit');
        self::assertResponseStatusCode($client->getResponse(), 404);
    }

    public function testANewTaskStartsAsTodayAndMineOrAsWhatTheShortFormHeld(): void
    {
        $client = $this->asDragos();
        $oana = $this->who('Oana')->asString();

        $plain = $this->editor($client, '/tasks/new');
        self::assertSame(self::TODAY, $plain->filter('input[name="task_draft[day]"]')->attr('value'));
        self::assertSame(
            [$this->who('Dragos')->asString()],
            $plain->filter('input[name="task_draft[people][]"][checked]')->extract(['value']),
        );
        self::assertSame(
            'none',
            $plain->filter('select[name="task_draft[repeat][kind]"] option[selected]')->attr('value'),
        );
        self::assertSame('none', $plain->filter('input[name="task_draft[priority]"][checked]')->attr('value'));

        $carried = $this->editor($client, '/tasks/new?title=Buy+stamps&day=2026-12-24&people[]=' . $oana);
        self::assertSame('Buy stamps', $carried->filter('input[name="task_draft[title]"]')->attr('value'));
        self::assertSame('2026-12-24', $carried->filter('input[name="task_draft[day]"]')->attr('value'));
        self::assertSame([$oana], $carried->filter('input[name="task_draft[people][]"][checked]')->extract(['value']));

        $nothing = $this->editor($client, '/tasks/new?title=Sort+the+cellar&day=');
        self::assertSame('', $nothing->filter('input[name="task_draft[day]"]')->attr('value'));
        self::assertCount(0, $nothing->filter('input[name="task_draft[people][]"][checked]'));
    }

    public function testANewTaskIsSavedWithEverythingAndThenOpened(): void
    {
        $client = $this->asDragos();
        $kitchen = Tag\Id::generate();
        $this->send(new AddTag($kitchen, 'Kitchen', Colour::Amber));
        // However they are pressed, people are kept in the order the form lists them.
        $people = [$this->who('Dragos')->asString(), $this->who('Oana')->asString()];

        $answer = $this->press($client, $this->editor($client, '/tasks/new'), 'save', [
            'task_draft.title' => '  Descale the machine  ',
            'task_draft.day' => '2026-12-23',
            'task_draft.time' => '18',
            'task_draft.repeat.kind' => 'every',
            'task_draft.repeat.count' => '2',
            'task_draft.repeat.unit' => 'months',
            'task_draft.repeat.fromCompletion' => '1',
            'task_draft.people' => Vec\reverse($people),
            'task_draft.sharing' => 'all',
            'task_draft.tags' => [$kitchen->asString()],
            'task_draft.priority' => 'high',
            'task_draft.takesDays' => '2',
            'task_draft.notes' => 'With **citric acid**.',
        ]);

        $round = $this->open('Descale the machine') ?? self::fail('The task was not added.');
        $definition = $round->task()->definition();

        self::assertSame(['Added.', 'tasks:open'], Shown::said($answer));
        self::assertStringContainsString(
            '\/tasks\/' . $round->task()->id()->asString(),
            html_entity_decode((string) $answer->getContent()),
        );
        self::assertSame(['2026-12-23', '18:00'], [$round->day()?->asString(), $round->time()?->asString()]);
        self::assertSame('Every 2 months, counted from the day it was done', $this->inWords($round->task()));
        self::assertSame($people, Vec\map($definition->people, static fn($person): string => $person->asString()));
        self::assertSame(Sharing::All, $definition->sharing);
        self::assertTrue($definition->tags[0]->equals($kitchen));
        self::assertSame(Priority::High, $definition->priority);
        self::assertSame(2, $definition->takesDays);
        self::assertSame('With **citric acid**.', $definition->notes);
    }

    public function testATaskIsShownAsItIsAndSavedWithItsDateInOneGo(): void
    {
        $client = $this->asDragos();
        $bin = $this->addAs(
            new Definition(
                'Take out the bin',
                'The **blue** one.',
                Priority::Low,
                $this->people('Oana', 'Dragos'),
                Sharing::All,
                repeat: new Every(2, Unit::Weeks, Day::fromString(self::TODAY)),
                takesDays: 2,
            ),
            self::TODAY . ' 18:00',
        );

        $editor = $this->editor($client, '/tasks/' . $bin->asString() . '/edit');
        self::assertSame('18:00', $editor->filter('input[name="task_draft[time]"]')->attr('value'));
        self::assertSame(
            'every',
            $editor->filter('select[name="task_draft[repeat][kind]"] option[selected]')->attr('value'),
        );
        self::assertSame('2', $editor->filter('input[name="task_draft[repeat][count]"]')->attr('value'));
        self::assertSame(
            'weeks',
            $editor->filter('select[name="task_draft[repeat][unit]"] option[selected]')->attr('value'),
        );
        self::assertSame('all', $editor->filter('input[name="task_draft[sharing]"][checked]')->attr('value'));
        self::assertSame('low', $editor->filter('input[name="task_draft[priority]"][checked]')->attr('value'));
        self::assertSame('The **blue** one.', $editor->filter('textarea[name="task_draft[notes]"]')->text());
        self::assertSame(
            'Then: Mon 04.01.2027, Mon 18.01.2027, Mon 01.02.2027',
            $editor->filter('.tasks-editor-next')->text(),
        );
        self::assertSame('Edit', $editor->filter('.task-title')->text());

        $answer = $this->press($client, $editor, 'save', [
            'task_draft.title' => 'Take out the paper bin',
            'task_draft.day' => '2026-12-28',
            'task_draft.time' => '',
            'task_draft.people' => [],
        ]);

        $task = $this->task($bin);
        self::assertSame(['Saved.', 'tasks:open'], Shown::said($answer));
        self::assertSame('Take out the paper bin', $task->definition()->title);
        self::assertSame(['2026-12-28', null], [
            $task->round()->day()?->asString(),
            $task->round()->time()?->asString(),
        ]);
        self::assertSame([], $task->people());
        self::assertSame('Every 2 weeks', $this->inWords($task));
        self::assertSame(
            [Action::Added, Action::Rescheduled, Action::Edited],
            Vec\map($task->log(), static fn(Entry $entry): Action => $entry->action),
        );

        $this->send(new CompleteTask($bin, $this->who('Dragos'), $this->who('Dragos')));
        self::assertSame('2027-01-11', $this->task($bin)->round()->day()?->asString());
    }

    public function testATaskThatHasEndedIsEditedWithoutItsDate(): void
    {
        $client = $this->asDragos();
        $plants = $this->add('Water the plants');
        $this->send(new CompleteTask($plants, $this->who('Dragos'), $this->who('Dragos')));

        $editor = $this->editor($client, '/tasks/' . $plants->asString() . '/edit');
        self::assertCount(0, $editor->filter('input[name="task_draft[day]"]'));
        self::assertCount(0, $editor->filter('input[name="task_draft[time]"]'));

        $this->press($client, $editor, 'save', ['task_draft.title' => 'Water all the plants']);

        self::assertSame('Water all the plants', $this->task($plants)->definition()->title);
        self::assertSame(self::TODAY, $this->task($plants)->round()->day()?->asString());
        self::assertTrue($this->task($plants)->isEnded());
    }

    public function testSharingIsAskedOnlyOfSeveralPeopleAndATagMadeBesideTheFormIsChosen(): void
    {
        $client = $this->asDragos();
        $task = $this->add('Water the plants');
        $editor = $this->editor($client, '/tasks/' . $task->asString() . '/edit');
        self::assertCount(0, $editor->filter('input[name="task_draft[sharing]"]'));

        $two = Panel::editor(new Crawler((string) $this->press($client, $editor, '', [
            'task_draft.people' => [$this->who('Dragos')->asString(), $this->who('Oana')->asString()],
        ])->getContent()));
        self::assertCount(2, $two->filter('input[name="task_draft[sharing]"]'));

        $garden = Tag\Id::generate();
        $this->send(new AddTag($garden, 'Garden', Colour::Green));
        $tagged = Panel::editor(new Crawler((string) $this->press($client, $editor, 'tagged', with: [
            'tag' => $garden->asString(),
        ])->getContent()));

        self::assertSame(
            [$garden->asString()],
            $tagged->filter('input[name="task_draft[tags][]"][checked]')->extract(['value']),
        );
        self::assertSame('green', $tagged->filter('.pick-dot')->attr('data-colour'));
    }

    private function editor(KernelBrowser $client, string $address): Crawler
    {
        return Panel::editor($client->request('GET', $address));
    }

    private function inWords(Task $task): string
    {
        $rule = $task->definition()->repeat;

        return $rule === null ? '' : $this->getContainerService(Repeats::class)->inWords($rule);
    }
}
