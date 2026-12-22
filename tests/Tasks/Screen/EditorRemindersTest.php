<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Screen;

use Lares\Tasks\Command\SetReminders\SetReminders;
use Lares\Tasks\Components\Editor;
use Lares\Tasks\Form\RemindersDraft;
use Lares\Tasks\Form\RemindersDraftType;
use Lares\Tasks\Form\TaskDraft;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Model\Task\Reminders;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Response;

#[CoversClass(Editor::class)]
#[CoversClass(TaskDraft::class)]
#[CoversClass(RemindersDraft::class)]
#[CoversClass(RemindersDraftType::class)]
final class EditorRemindersTest extends ScreenTestCase
{
    public function testANewTaskRemindsWhenItIsDueAndNothingMore(): void
    {
        $client = $this->asDragos();

        $editor = $this->editor($client, '/tasks/new');

        self::assertCount(1, $editor->filter('input[name="task_draft[reminders][on]"][checked]'));
        self::assertCount(1, $editor->filter('input[name="task_draft[reminders][atDue]"][checked]'));
        self::assertSame('', $editor->filter('input[name="task_draft[reminders][daysBefore]"]')->attr('value'));
        self::assertSame('', $editor->filter('input[name="task_draft[reminders][daysAfter]"]')->attr('value'));
        // The day to start is only there to be reminded of once the task takes days.
        self::assertCount(0, $editor->filter('input[name="task_draft[reminders][atStart]"]'));

        $long = self::drawnAgain($this->press($client, $editor, '', ['task_draft.takesDays' => '3']));
        self::assertCount(1, $long->filter('input[name="task_draft[reminders][atStart]"]'));

        $this->press($client, $editor, 'save', ['task_draft.title' => 'Clean the oven']);
        $task = $this->open('Clean the oven')?->task() ?? self::fail('The task was not added.');

        self::assertEquals(new Reminders(on: true), $task->reminders());
    }

    public function testWhenATaskRemindsIsSavedWithTheRest(): void
    {
        $client = $this->asDragos();
        $fence = $this->addAs(
            new Definition('Paint the fence', people: $this->people('Dragos'), takesDays: 3),
            '2026-12-28',
        );

        $answer = $this->press($client, $this->editor($client, '/tasks/' . $fence->asString() . '/edit'), 'save', [
            'task_draft.reminders.atDue' => null,
            'task_draft.reminders.daysBefore' => '14',
            'task_draft.reminders.daysAfter' => '2',
            'task_draft.reminders.atStart' => '1',
        ]);

        self::assertSame(['Saved.', 'tasks:open'], Shown::said($answer));
        self::assertEquals(
            new Reminders(on: true, atDue: false, daysBefore: 14, daysAfter: 2, atStart: true),
            $this->task($fence)->reminders(),
        );

        $again = $this->editor($client, '/tasks/' . $fence->asString() . '/edit');
        self::assertCount(0, $again->filter('input[name="task_draft[reminders][atDue]"][checked]'));
        self::assertSame('14', $again->filter('input[name="task_draft[reminders][daysBefore]"]')->attr('value'));
        self::assertCount(1, $again->filter('input[name="task_draft[reminders][atStart]"][checked]'));
    }

    public function testSwitchedOffItKeepsItsSettingsAndShowsNoneOfThem(): void
    {
        $client = $this->asDragos();
        $oven = $this->add('Clean the oven');
        $this->send(new SetReminders($oven, new Reminders(on: true, daysBefore: 3)));
        $editor = $this->editor($client, '/tasks/' . $oven->asString() . '/edit');

        $off = self::drawnAgain($this->press($client, $editor, '', ['task_draft.reminders.on' => null]));
        self::assertCount(0, $off->filter('input[name="task_draft[reminders][on]"][checked]'));
        self::assertCount(0, $off->filter('input[name="task_draft[reminders][daysBefore]"]'));

        $this->press($client, $editor, 'save', ['task_draft.reminders.on' => null]);

        self::assertEquals(new Reminders(on: false, daysBefore: 3), $this->task($oven)->reminders());
    }

    public function testDaysOutOfReasonAreRefusedAndATaskWithoutADateIsToldItRemindsOfNothing(): void
    {
        $client = $this->asDragos();
        $oven = $this->add('Clean the oven', null);
        $editor = $this->editor($client, '/tasks/' . $oven->asString() . '/edit');

        self::assertStringContainsString('Without a date there is nothing to remind of.', $editor->text());

        $answer = $this->press($client, $editor, 'save', ['task_draft.reminders.daysBefore' => '400']);

        self::assertSame(422, $answer->getStatusCode());
        self::assertEquals(new Reminders(on: true), $this->task($oven)->reminders());
    }

    private function editor(KernelBrowser $client, string $address): Crawler
    {
        return Panel::editor($client->request('GET', $address));
    }

    private static function drawnAgain(Response $answer): Crawler
    {
        return new Crawler((string) $answer->getContent());
    }
}
