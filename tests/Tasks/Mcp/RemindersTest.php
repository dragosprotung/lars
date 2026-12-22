<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Mcp;

use Lares\Tasks\Mcp\Drafting;
use Lares\Tasks\Mcp\TaskAdd;
use Lares\Tasks\Mcp\TaskEdit;
use Lares\Tasks\Mcp\Written;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Reminders;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(TaskAdd::class)]
#[CoversClass(TaskEdit::class)]
#[CoversClass(Drafting::class)]
#[CoversClass(Written::class)]
final class RemindersTest extends McpTestCase
{
    private const array AT_DUE = [
        'on' => true,
        'atDue' => true,
        'daysBefore' => null,
        'daysAfter' => null,
        'atStart' => false,
    ];

    public function testATaskRemindsWhenItIsDueUnlessItIsToldMore(): void
    {
        $client = $this->asProgramOf();

        $plain = $this->call($client, 'task_add', ['title' => 'Clean the oven', 'day' => '2026-12-23']);
        $deadline = $this->call($client, 'task_add', [
            'title' => 'Tax return',
            'day' => '2027-06-19',
            'takesDays' => 7,
            'reminders' => ['daysBefore' => 28, 'daysAfter' => 2, 'atStart' => true],
        ]);
        $silent = $this->call($client, 'task_add', ['title' => 'Someday', 'reminders' => ['on' => false]]);

        self::assertSame(self::AT_DUE, $plain['reminders']);
        self::assertSame(
            ['on' => true, 'atDue' => true, 'daysBefore' => 28, 'daysAfter' => 2, 'atStart' => true],
            $deadline['reminders'],
        );
        self::assertSame([...self::AT_DUE, 'on' => false], $silent['reminders']);
        self::assertEquals(
            new Reminders(on: true, daysBefore: 28, daysAfter: 2, atStart: true),
            $this->task(Task\Id::fromString((string) $deadline['id']))->reminders(),
        );
    }

    public function testOnlyWhatIsGivenOfTheRemindersChangesAndTheRestOfTheTaskStays(): void
    {
        $client = $this->asProgramOf();
        $task = $this->call($client, 'task_add', [
            'title' => 'Tax return',
            'day' => '2027-06-19',
            'reminders' => ['daysBefore' => 28, 'daysAfter' => 2],
        ]);
        $id = (string) $task['id'];

        $changed = $this->call($client, 'task_edit', [
            'id' => $id,
            'reminders' => ['daysBefore' => 14, 'daysAfter' => 0],
        ]);

        self::assertSame(
            ['on' => true, 'atDue' => true, 'daysBefore' => 14, 'daysAfter' => null, 'atStart' => false],
            $changed['reminders'],
        );
        self::assertSame(self::without($task, 'reminders', 'history'), self::without($changed, 'reminders', 'history'));

        // An edit that does not speak of them leaves them alone.
        $renamed = $this->call($client, 'task_edit', ['id' => $id, 'title' => 'Tax return for 2026']);
        self::assertSame($changed['reminders'], $renamed['reminders']);
    }
}
