<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Mcp;

use Doctrine\DBAL\Connection;
use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Colour;
use Lares\Tasks\Command\AddStep\AddStep;
use Lares\Tasks\Command\CompleteTask\CompleteTask;
use Lares\Tasks\Command\SetTaskWaiting\SetTaskWaiting;
use Lares\Tasks\Command\TickStep\TickStep;
use Lares\Tasks\Mcp\Book;
use Lares\Tasks\Mcp\Given;
use Lares\Tasks\Mcp\House;
use Lares\Tasks\Mcp\Names;
use Lares\Tasks\Mcp\TaskGet;
use Lares\Tasks\Mcp\TasksList;
use Lares\Tasks\Mcp\Written;
use Lares\Tasks\Model\Repeat\Every;
use Lares\Tasks\Model\Repeat\Nth;
use Lares\Tasks\Model\Repeat\NthWeekday;
use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Model\Task\Priority;
use Lares\Tasks\Model\Task\Sharing;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Psl\DateTime\Weekday;
use Psl\Type;
use Psl\Vec;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

#[CoversClass(House::class)]
#[CoversClass(TasksList::class)]
#[CoversClass(TaskGet::class)]
#[CoversClass(Names::class)]
#[CoversClass(Book::class)]
#[CoversClass(Given::class)]
#[CoversClass(Written::class)]
final class ReadingTest extends McpTestCase
{
    public function testTheHouseIsTodayWhoAsksThePeopleAndTheTags(): void
    {
        $client = $this->asProgramOf('oana');
        $this->tag('House', Colour::Green);
        $this->tag('Car', Colour::Blue);

        self::assertSame(
            [
                'today' => '2026-12-21',
                'weekday' => 'monday',
                'time' => '12:00',
                'timezone' => 'Europe/Berlin',
                'me' => 'Oana',
                'people' => [
                    ['name' => 'Dragos', 'signsIn' => true],
                    ['name' => 'Oana', 'signsIn' => true],
                    ['name' => 'Adara', 'signsIn' => false],
                    ['name' => 'Astrid', 'signsIn' => false],
                    ['name' => 'Cleaning help', 'signsIn' => false],
                ],
                'tags' => [['name' => 'Car', 'colour' => 'blue'], ['name' => 'House', 'colour' => 'green']],
            ],
            $this->call($client, 'house'),
        );
    }

    public function testTheListIsMineWithWhatIsAnyonesUnlessSomeoneElseIsAskedFor(): void
    {
        $client = $this->asProgramOf();
        $this->add('Mine', '2026-12-21 18:00');
        $this->add('Hers', '2026-12-22', ['Oana']);
        $this->add('Anyone\'s', null, []);

        self::assertSame(['Mine', 'Anyone\'s'], $this->titles($client));
        self::assertSame(['Mine', 'Anyone\'s'], $this->titles($client, ['whose' => 'me']));
        self::assertSame(['Mine', 'Hers', 'Anyone\'s'], $this->titles($client, ['whose' => 'everyone']));
        self::assertSame(['Hers'], $this->titles($client, ['whose' => 'oana']));
        self::assertSame(['Mine'], $this->titles($client, ['whose' => 'Dragos']));
    }

    public function testALineSaysWhatThereIsToATaskAndLeavesOutWhatIsNot(): void
    {
        $client = $this->asProgramOf();
        $house = $this->tag('House', Colour::Green);
        $filter = $this->addAs(
            new Definition(
                'Change the filter',
                priority: Priority::High,
                people: $this->people('Dragos', 'Oana'),
                tags: [$house],
                repeat: new Every(2, Unit::Months, Day::fromString(self::TODAY), fromCompletion: true),
                takesDays: 2,
            ),
            '2026-12-23 18:00',
        );
        $step = Step\Id::generate();
        $this->send(new AddStep($filter, $step, 'Order one', $this->who('Oana'), Day::fromString('2026-12-20')));
        $this->send(new AddStep($filter, Step\Id::generate(), 'Put it in'));
        $plain = $this->add('Something plain', null, []);

        $list = $this->call($client, 'tasks_list', ['whose' => 'everyone']);

        self::assertSame('2026-12-21', $list['today']);
        self::assertSame(
            [
                [
                    'id' => $filter->asString(),
                    'title' => 'Change the filter',
                    'step' => ['id' => $step->asString(), 'title' => 'Order one'],
                    'group' => 'overdue',
                    'day' => '2026-12-20',
                    'overdue' => true,
                    'state' => 'open',
                    'people' => ['Oana'],
                    'tags' => ['House'],
                    'priority' => 'high',
                    'repeats' => 'Every 2 months, counted from the day it was done',
                ],
                [
                    'id' => $filter->asString(),
                    'title' => 'Change the filter',
                    'group' => 'today',
                    'day' => '2026-12-23',
                    'time' => '18:00',
                    'state' => 'open',
                    'startBy' => '2026-12-21',
                    'people' => ['Dragos', 'Oana'],
                    'tags' => ['House'],
                    'priority' => 'high',
                    'repeats' => 'Every 2 months, counted from the day it was done',
                    'steps' => '0 of 2 done',
                ],
                ['id' => $plain->asString(), 'title' => 'Something plain', 'group' => 'no-date', 'state' => 'open'],
            ],
            $list['tasks'],
        );
    }

    public function testEveryConditionNarrowsTheListFurther(): void
    {
        $client = $this->asProgramOf();
        $car = $this->tag('Car', Colour::Blue);
        $house = $this->tag('House', Colour::Green);
        $this->addAs(new Definition('Wash the car', people: $this->people('Dragos'), tags: [$car]), '2026-12-22');
        $this->addAs(new Definition('Book the garage', people: $this->people('Dragos'), tags: [$car]), '2027-02-01');
        $this->addAs(
            new Definition('Clean the oven', 'With the car sponge', people: $this->people('Dragos'), tags: [$house]),
        );
        $parcel = $this->add('Wait for the parcel', '2026-12-28');
        $this->send(
            new SetTaskWaiting($parcel, $this->who('Dragos'), 'For the courier', Day::fromString('2026-12-27')),
        );
        $done = $this->add('Done already');
        $this->send(new CompleteTask($done, $this->who('Dragos'), $this->who('Dragos')));

        self::assertEqualsCanonicalizing(
            ['Clean the oven', 'Wash the car', 'Wait for the parcel', 'Book the garage'],
            $this->titles($client),
        );
        self::assertEqualsCanonicalizing(['Wash the car', 'Clean the oven'], $this->titles($client, ['text' => 'CAR']));
        self::assertEqualsCanonicalizing(
            ['Wash the car', 'Book the garage'],
            $this->titles($client, ['tags' => ['car']]),
        );
        self::assertEqualsCanonicalizing(
            ['Wash the car', 'Book the garage', 'Clean the oven'],
            $this->titles($client, ['tags' => ['Car', 'House']]),
        );
        self::assertSame(['Wash the car'], $this->titles($client, ['tags' => ['Car'], 'withinDays' => 7]));
        self::assertSame(
            ['Book the garage'],
            $this->titles($client, ['from' => '2027-01-01', 'until' => '2027-03-01']),
        );
        self::assertSame(['Wait for the parcel'], $this->titles($client, ['states' => ['waiting']]));
        self::assertSame(['Done already'], $this->titles($client, ['states' => ['Done']]));

        $waiting = Type\vec(Type\dict(Type\string(), Type\mixed()))
            ->coerce($this->call($client, 'tasks_list', ['states' => ['waiting']])['tasks']);
        self::assertSame('2026-12-27', $waiting[0]['checkAgain'] ?? null);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function mistakes(): iterable
    {
        yield 'someone nobody knows' => [
            ['whose' => 'Bob'],
            'Nobody of the house is called "Bob". There are: Dragos, Oana, Adara, Astrid, Cleaning help.',
        ];
        yield 'a tag there is not' => [['tags' => ['Garden']], 'There is no tag "Garden". There are: Car.'];
        yield 'a day written the house\'s way' => [
            ['from' => '24.12.2026'],
            '"24.12.2026" is not a day: it is written as 2026-12-24.',
        ];
        yield 'a state there is not' => [
            ['states' => ['finished']],
            '"finished" is no state. There are: open, in-progress, waiting, done, skipped, closed.',
        ];
        yield 'no days ahead' => [['withinDays' => 0], 'withinDays is at least 1.'];
    }

    /**
     * @param array<string, mixed> $arguments
     */
    #[DataProvider('mistakes')]
    public function testAMistakeIsRefusedWithWhatWasExpected(array $arguments, string $said): void
    {
        $client = $this->asProgramOf();
        $this->tag('Car', Colour::Blue);

        self::assertSame($said, $this->refused($client, 'tasks_list', $arguments));
    }

    public function testATaskIsGivenWholeInEnglishWhateverItsPersonReads(): void
    {
        $client = $this->asProgramOf();
        $this->getContainerService(Connection::class)->executeStatement(
            "UPDATE core_person SET language = 'de' WHERE account = 'dragos'",
        );
        $kids = $this->tag('Kids', Colour::Violet);
        $phones = $this->addAs(
            new Definition(
                'Free up space on the phones',
                'Clear the **camera roll**.',
                people: $this->people('Dragos', 'Oana'),
                sharing: Sharing::All,
                tags: [$kids],
                repeat: new NthWeekday(Nth::Second, Weekday::Saturday),
            ),
            '2026-12-22 10:00',
        );
        $first = Step\Id::generate();
        $second = Step\Id::generate();
        $this->send(new AddStep($phones, $first, 'His phone', $this->who('Dragos')));
        $this->send(new AddStep($phones, $second, 'Her phone', $this->who('Oana'), Day::fromString('2026-12-22')));
        $this->send(new TickStep($phones, $first, $this->who('Dragos'), $this->who('Dragos')));
        $this->send(new CompleteTask($phones, $this->who('Oana'), $this->who('Dragos')));

        self::assertSame(
            [
                'id' => $phones->asString(),
                'title' => 'Free up space on the phones',
                'notes' => 'Clear the **camera roll**.',
                'priority' => 'none',
                'people' => ['Dragos', 'Oana'],
                'shared' => 'all',
                'tags' => ['Kids'],
                'repeat' => [
                    'kind' => 'nth-weekday',
                    'nth' => 'second',
                    'weekday' => 'saturday',
                    'inWords' => 'On the second Saturday of the month',
                ],
                'takesDays' => null,
                'reminders' => [
                    'on' => true,
                    'atDue' => true,
                    'daysBefore' => null,
                    'daysAfter' => null,
                    'atStart' => false,
                ],
                'state' => 'open',
                'day' => '2026-12-22',
                'time' => '10:00',
                'overdue' => false,
                'startBy' => null,
                'waitingFor' => null,
                'checkAgain' => null,
                'delegatedTo' => null,
                'doneBy' => ['Oana'],
                'stillToDoIt' => ['Dragos'],
                'steps' => [
                    [
                        'id' => $first->asString(),
                        'title' => 'His phone',
                        'person' => 'Dragos',
                        'day' => null,
                        'done' => true,
                    ],
                    [
                        'id' => $second->asString(),
                        'title' => 'Her phone',
                        'person' => 'Oana',
                        'day' => '2026-12-22',
                        'done' => false,
                    ],
                ],
                'history' => [
                    '21.12.2026 12:00 Dragos ticked the part of Oana.',
                    '21.12.2026 12:00 Dragos did the step “His phone”.',
                    '21.12.2026 12:00 Dragos added the task.',
                ],
            ],
            $this->call($client, 'task_get', ['id' => $phones->asString()]),
        );
    }

    public function testATaskThatIsNotThereIsSaidSo(): void
    {
        $client = $this->asProgramOf();

        self::assertSame('"the oven" is not the id of a task.', $this->refused($client, 'task_get', [
            'id' => 'the oven',
        ]));
        self::assertSame('There is no task with the id "01a299b7-bbcd-6993-3325-ef8eeae711f0".', $this->refused(
            $client,
            'task_get',
            ['id' => '01a299b7-bbcd-6993-3325-ef8eeae711f0'],
        ));
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return list<string>
     */
    private function titles(KernelBrowser $client, array $arguments = []): array
    {
        return Vec\map(
            Type\vec(Type\dict(Type\string(), Type\mixed()))
                ->coerce($this->call($client, 'tasks_list', $arguments)['tasks']),
            static fn(array $row): string => Type\string()->coerce($row['title'] ?? ''),
        );
    }
}
