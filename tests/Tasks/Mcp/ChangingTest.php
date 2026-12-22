<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Mcp;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Command\CompleteTask\CompleteTask;
use Lares\Tasks\Mcp\Changes;
use Lares\Tasks\Mcp\Drafting;
use Lares\Tasks\Mcp\Given;
use Lares\Tasks\Mcp\TaskAdd;
use Lares\Tasks\Mcp\TaskEdit;
use Lares\Tasks\Model\Repeat\Every;
use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Projection\Rounds;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Psl\Str;
use Psl\Type;

#[CoversClass(TaskAdd::class)]
#[CoversClass(TaskEdit::class)]
#[CoversClass(Changes::class)]
#[CoversClass(Drafting::class)]
#[CoversClass(Given::class)]
final class ChangingTest extends McpTestCase
{
    public function testATaskIsAddedWithEverythingItIsAndAnsweredAsStored(): void
    {
        $client = $this->asProgramOf('oana');
        $this->tag('Kitchen');

        $answer = $this->call($client, 'task_add', [
            'title' => '  Descale the kettle ',
            'notes' => 'With the **citric** one.',
            'day' => '2026-12-26',
            'time' => '10:00',
            'people' => ['Dragos', 'me', 'dragos'],
            'shared' => 'all',
            'tags' => ['kitchen'],
            'priority' => 'High',
            'repeat' => ['kind' => 'every', 'count' => 2, 'unit' => 'months', 'fromCompletion' => true],
            'takesDays' => 3,
            'steps' => [
                ['title' => 'Buy descaler', 'day' => '2026-12-23'],
                ['title' => 'Run it twice', 'person' => 'Dragos'],
            ],
        ]);
        $steps = Type\vec(Type\dict(Type\string(), Type\mixed()))->coerce($answer['steps']);

        self::assertSame(
            [
                'title' => 'Descale the kettle',
                'notes' => 'With the **citric** one.',
                'priority' => 'high',
                'people' => ['Dragos', 'Oana'],
                'shared' => 'all',
                'tags' => ['Kitchen'],
                'repeat' => [
                    'kind' => 'every',
                    'count' => 2,
                    'unit' => 'months',
                    'fromCompletion' => true,
                    'inWords' => 'Every 2 months, counted from the day it was done',
                ],
                'takesDays' => 3,
                'state' => 'open',
                'day' => '2026-12-26',
                'time' => '10:00',
            ],
            self::only(
                $answer,
                'title',
                'notes',
                'priority',
                'people',
                'shared',
                'tags',
                'repeat',
                'takesDays',
                'state',
                'day',
                'time',
            ),
        );
        self::assertSame([
            ['title' => 'Buy descaler', 'person' => null, 'day' => '2026-12-23', 'done' => false],
            ['title' => 'Run it twice', 'person' => 'Dragos', 'day' => null, 'done' => false],
        ], [
            self::only($steps[0], 'title', 'person', 'day', 'done'),
            self::only($steps[1], 'title', 'person', 'day', 'done'),
        ]);
        // Whoever's token it is did it, and the history says nothing else.
        self::assertSame(['21.12.2026 12:00 Oana added the task.'], $answer['history']);
        self::assertSame($answer, $this->call($client, 'task_get', ['id' => $answer['id']]));
    }

    public function testATaskWithOnlyATitleIsMineAndHasNoDateAndAnEmptyListMakesItAnyones(): void
    {
        $client = $this->asProgramOf();

        $mine = $this->call($client, 'task_add', ['title' => 'Clean the oven']);
        $anyones = $this->call($client, 'task_add', ['title' => 'Take out the bins', 'people' => []]);

        self::assertSame(
            [
                'priority' => 'none',
                'people' => ['Dragos'],
                'shared' => 'any',
                'tags' => [],
                'repeat' => null,
                'day' => null,
                'time' => null,
            ],
            self::only($mine, 'people', 'shared', 'tags', 'priority', 'repeat', 'day', 'time'),
        );
        self::assertSame([], $anyones['people']);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, array<string, mixed>}>
     */
    public static function rules(): iterable
    {
        yield 'every week, from the task\'s day' => [
            ['kind' => 'every'],
            ['kind' => 'every', 'count' => 1, 'unit' => 'weeks', 'fromCompletion' => false, 'inWords' => 'Every week'],
        ];
        yield 'on set weekdays' => [
            ['kind' => 'weekdays', 'weekdays' => ['thursday', 'monday']],
            ['kind' => 'weekdays', 'weekdays' => ['monday', 'thursday'], 'inWords' => 'Every Monday and Thursday'],
        ];
        yield 'on the weekday of the task\'s day' => [
            ['kind' => 'weekdays'],
            ['kind' => 'weekdays', 'weekdays' => ['saturday'], 'inWords' => 'Every Saturday'],
        ];
        yield 'on a weekday of the month' => [
            ['kind' => 'nth-weekday', 'nth' => 'last', 'weekday' => 'friday'],
            [
                'kind' => 'nth-weekday',
                'nth' => 'last',
                'weekday' => 'friday',
                'inWords' => 'On the last Friday of the month',
            ],
        ];
        yield 'on a day of the month' => [
            ['kind' => 'day-of-month', 'day' => 15],
            ['kind' => 'day-of-month', 'day' => 15, 'inWords' => 'On the 15th of the month'],
        ];
        yield 'yearly, on the task\'s day' => [
            ['kind' => 'yearly'],
            ['kind' => 'yearly', 'month' => 12, 'day' => 26, 'inWords' => 'Every year on 26.12.'],
        ];
    }

    /**
     * @param array<string, mixed> $given
     * @param array<string, mixed> $stored
     */
    #[DataProvider('rules')]
    public function testEveryKindOfRuleIsStoredAndWhatIsLeftOutComesFromTheDay(array $given, array $stored): void
    {
        $client = $this->asProgramOf();

        $answer = $this->call($client, 'task_add', [
            'title' => 'Water the plants',
            'day' => '2026-12-26',
            'repeat' => $given,
        ]);

        self::assertSame($stored, $answer['repeat']);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function mistakes(): iterable
    {
        yield 'no title' => [['title' => '  '], 'title: This value should not be blank.'];
        yield 'a title that is too long' => [
            ['title' => Str\repeat('a', multiplier: 201)],
            'title: This value is too long. It should have 200 characters or less.',
        ];
        yield 'a time and a rule without a day' => [
            ['title' => 'Clean the oven', 'time' => '18:00', 'repeat' => ['kind' => 'yearly']],
            'day: A task that repeats needs a date. time: A time needs a day.',
        ];
        yield 'a day written the house\'s way' => [
            ['title' => 'Clean the oven', 'day' => '26.12.2026'],
            '"26.12.2026" is not a day: it is written as 2026-12-24.',
        ];
        yield 'a tag there is not' => [
            ['title' => 'Clean the oven', 'tags' => ['Oven']],
            'There is no tag "Oven". There are: Kitchen.',
        ];
        yield 'a priority there is not' => [
            ['title' => 'Clean the oven', 'priority' => 'urgent'],
            '"urgent" is no priority. There are: none, low, medium, high.',
        ];
        yield 'a date no year has' => [
            [
                'title' => 'Clean the oven',
                'day' => '2026-12-26',
                'repeat' => ['kind' => 'yearly', 'month' => 2, 'day' => 30],
            ],
            'repeat.dayOfYear: No year has such a date.',
        ];
        yield 'a step that is nobody\'s' => [
            [
                'title' => 'Clean the oven',
                'steps' => [['title' => 'Spray it'], ['title' => 'Wipe it', 'person' => 'Bob']],
            ],
            'Nobody of the house is called "Bob". There are: Dragos, Oana, Adara, Astrid, Cleaning help.',
        ];
        yield 'a step without a title' => [
            ['title' => 'Clean the oven', 'steps' => [['title' => 'Spray it'], ['title' => ' ']]],
            'title: This value should not be blank.',
        ];
    }

    /**
     * @param array<string, mixed> $arguments
     */
    #[DataProvider('mistakes')]
    public function testAMistakeAddsNothingAndSaysWhatIsWrong(array $arguments, string $said): void
    {
        $client = $this->asProgramOf();
        $this->tag('Kitchen');

        self::assertSame($said, $this->refused($client, 'task_add', $arguments));
        self::assertSame([], $this->getContainerService(Rounds::class)->open());
    }

    public function testOnlyWhatIsGivenChanges(): void
    {
        $client = $this->asProgramOf();
        $kitchen = $this->tag('Kitchen');
        $this->tag('House');
        $oven = $this->addAs(
            new Definition(
                'Clean the oven',
                'With the spray.',
                people: $this->people('Dragos'),
                tags: [$kitchen],
                repeat: new Every(2, Unit::Weeks, Day::fromString('2026-12-22')),
                takesDays: 2,
            ),
            '2026-12-22 18:00',
        );
        $before = $this->call($client, 'task_get', ['id' => $oven->asString()]);

        $renamed = $this->call($client, 'task_edit', ['id' => $oven->asString(), 'title' => 'Clean the oven properly']);

        self::assertSame(
            [...self::without($before, 'history'), 'title' => 'Clean the oven properly'],
            self::without($renamed, 'history'),
        );

        $changed = $this->call($client, 'task_edit', [
            'id' => $oven->asString(),
            'day' => '2026-12-24',
            'people' => ['Oana', 'Adara'],
            'shared' => 'all',
            'tags' => ['House', 'Kitchen'],
            'priority' => 'low',
            'repeat' => ['kind' => 'day-of-month', 'day' => 31],
        ]);

        self::assertSame(
            [
                'title' => 'Clean the oven properly',
                'notes' => 'With the spray.',
                'priority' => 'low',
                'people' => ['Oana', 'Adara'],
                'shared' => 'all',
                'tags' => ['House', 'Kitchen'],
                'repeat' => ['kind' => 'day-of-month', 'day' => 31, 'inWords' => 'On the last day of the month'],
                'takesDays' => 2,
                'day' => '2026-12-24',
                'time' => '18:00',
            ],
            self::only(
                $changed,
                'title',
                'notes',
                'priority',
                'people',
                'shared',
                'tags',
                'repeat',
                'takesDays',
                'day',
                'time',
            ),
        );
    }

    public function testWhatIsGivenEmptyIsTakenAway(): void
    {
        $client = $this->asProgramOf();
        $oven = $this->addAs(
            new Definition(
                'Clean the oven',
                'With the spray.',
                people: $this->people('Dragos'),
                tags: [$this->tag('Kitchen')],
                repeat: new Every(2, Unit::Weeks, Day::fromString('2026-12-22')),
                takesDays: 2,
            ),
            '2026-12-22 18:00',
        );

        self::assertSame('day: A task that repeats needs a date. time: A time needs a day.', $this->refused(
            $client,
            'task_edit',
            ['id' => $oven->asString(), 'day' => ''],
        ));

        $emptied = $this->call($client, 'task_edit', [
            'id' => $oven->asString(),
            'notes' => '',
            'day' => '',
            'time' => '',
            'people' => [],
            'tags' => [],
            'repeat' => ['kind' => 'none'],
            'takesDays' => 0,
        ]);

        self::assertSame(
            [
                'title' => 'Clean the oven',
                'notes' => '',
                'people' => [],
                'tags' => [],
                'repeat' => null,
                'takesDays' => null,
                'day' => null,
                'time' => null,
            ],
            self::only($emptied, 'title', 'notes', 'people', 'tags', 'repeat', 'takesDays', 'day', 'time'),
        );
    }

    public function testATaskThatHasEndedKeepsItsDateAndATaskThatIsNotThereIsSaidSo(): void
    {
        $client = $this->asProgramOf();
        $done = $this->add('Done already');
        $this->send(new CompleteTask($done, $this->who('Dragos'), $this->who('Dragos')));

        self::assertSame('The task has ended and keeps the date it ended with: reopen it first.', $this->refused(
            $client,
            'task_edit',
            ['id' => $done->asString(), 'day' => '2026-12-30'],
        ));
        self::assertSame('Done for good', $this->call($client, 'task_edit', [
            'id' => $done->asString(),
            'title' => 'Done for good',
        ])['title']);
        self::assertSame('There is no task with the id "01a299b7-bbcd-6993-3325-ef8eeae711f0".', $this->refused(
            $client,
            'task_edit',
            ['id' => '01a299b7-bbcd-6993-3325-ef8eeae711f0', 'title' => 'x'],
        ));
    }
}
