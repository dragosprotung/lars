<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Screen;

use Lares\Tasks\Components\Editor;
use Lares\Tasks\Components\TaskView\Repeats;
use Lares\Tasks\Form\RepeatDraft;
use Lares\Tasks\Form\RepeatDraftType;
use Lares\Tasks\Form\TaskDraft;
use Lares\Tasks\Model\Task;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;

#[CoversClass(Editor::class)]
#[CoversClass(TaskDraft::class)]
#[CoversClass(RepeatDraft::class)]
#[CoversClass(RepeatDraftType::class)]
final class EditorRulesTest extends ScreenTestCase
{
    /**
     * @return iterable<string, array{array<string, mixed>, string, string}>
     */
    public static function kinds(): iterable
    {
        yield 'on weekdays' => [
            ['task_draft.repeat.kind' => 'weekdays', 'task_draft.repeat.weekdays' => ['1', '4']],
            'Every Monday and Thursday',
            'Then: Thu 24.12., Mon 28.12., Thu 31.12.',
        ];
        yield 'on a weekday of the month' => [
            ['task_draft.repeat.kind' => 'nth', 'task_draft.repeat.nth' => 'last', 'task_draft.repeat.weekday' => '5'],
            'On the last Friday of the month',
            'Then: Fri 25.12., Fri 29.01.2027, Fri 26.02.2027',
        ];
        yield 'on a day of the month' => [
            ['task_draft.repeat.kind' => 'day', 'task_draft.repeat.dayOfMonth' => '31'],
            'On the last day of the month',
            'Then: Thu 31.12., Sun 31.01.2027, Sun 28.02.2027',
        ];
        yield 'every year on a date' => [
            [
                'task_draft.repeat.kind' => 'yearly',
                'task_draft.repeat.dayOfYear' => '24',
                'task_draft.repeat.month' => '12',
            ],
            'Every year on 24.12.',
            'Then: Thu 24.12., Fri 24.12.2027, Sun 24.12.2028',
        ];
    }

    /**
     * @param array<string, mixed> $fields
     */
    #[DataProvider('kinds')]
    public function testEachKindOfRuleShowsItsFieldsAndTheDatesItGivesAndIsSaved(
        array $fields,
        string $words,
        string $then,
    ): void {
        $client = $this->asDragos();
        $task = $this->add('Water the plants');
        $editor = $this->editor($client, '/tasks/' . $task->asString() . '/edit');
        self::assertCount(0, $editor->filter('.tasks-editor-next'));

        $drawn = Panel::editor(new Crawler((string) $this->press($client, $editor, '', $fields)->getContent()));
        self::assertSame($then, $drawn->filter('.tasks-editor-next')->text());

        $this->press($client, $editor, 'save', $fields);
        self::assertSame($words, $this->inWords($this->task($task)));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function refused(): iterable
    {
        yield 'no title' => [['task_draft.title' => ' '], 'This value should not be blank.'];
        yield 'a rule without a date' => [
            ['task_draft.day' => '', 'task_draft.repeat.kind' => 'every'],
            'A task that repeats needs a date.',
        ];
        yield 'a time without a day' => [['task_draft.day' => '', 'task_draft.time' => '18:00'], 'A time needs a day.'];
        yield 'weekdays without one' => [
            ['task_draft.repeat.kind' => 'weekdays', 'task_draft.repeat.weekdays' => []],
            'Choose at least one weekday.',
        ];
        yield 'a date no year has' => [
            [
                'task_draft.repeat.kind' => 'yearly',
                'task_draft.repeat.dayOfYear' => '30',
                'task_draft.repeat.month' => '2',
            ],
            'No year has such a date.',
        ];
    }

    /**
     * @param array<string, mixed> $fields
     */
    #[DataProvider('refused')]
    public function testWhatDoesNotFitIsRefusedWithTheReason(array $fields, string $reason): void
    {
        $client = $this->asDragos();
        $task = $this->add('Water the plants');

        $answer = $this->press(
            $client,
            $this->editor($client, '/tasks/' . $task->asString() . '/edit'),
            'save',
            $fields,
        );

        self::assertSame(422, $answer->getStatusCode());
        self::assertStringContainsString($reason, new Crawler((string) $answer->getContent())->text());
        self::assertSame('Water the plants', $this->task($task)->definition()->title);
        self::assertFalse($this->task($task)->repeats());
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
