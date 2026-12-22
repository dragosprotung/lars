<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Mcp;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Command\AddStep\AddStep;
use Lares\Tasks\Mcp\Changes;
use Lares\Tasks\Mcp\TaskCopy;
use Lares\Tasks\Mcp\TaskDelegate;
use Lares\Tasks\Mcp\TaskDone;
use Lares\Tasks\Mcp\TaskMove;
use Lares\Tasks\Model\Repeat\Every;
use Lares\Tasks\Model\Repeat\Unit;
use Lares\Tasks\Model\Round\State;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Model\Task\Sharing;
use Lares\Tasks\Projection\Rounds;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Iter;
use Psl\Str;
use Psl\Type;

#[CoversClass(TaskDone::class)]
#[CoversClass(TaskMove::class)]
#[CoversClass(TaskDelegate::class)]
#[CoversClass(TaskCopy::class)]
#[CoversClass(Changes::class)]
final class MovingTest extends McpTestCase
{
    public function testDoneIsMineWhenTheTaskIsAndItsOnePersonsWhenItIsSomeoneElses(): void
    {
        $client = $this->asProgramOf();
        $mine = $this->add('Mine');
        $anyones = $this->add('Anyone\'s', people: []);
        $hers = $this->add('Hers', people: ['Oana']);
        $theirs = $this->add('Theirs', people: ['Oana', 'Adara']);

        self::assertSame('done', $this->call($client, 'task_done', ['id' => $mine->asString()])['state']);
        self::assertSame(['Dragos'], $this->call($client, 'task_done', ['id' => $anyones->asString()])['doneBy']);
        self::assertSame(
            ['21.12.2026 12:00 Dragos ticked it for Oana.', '21.12.2026 12:00 Dragos added the task.'],
            $this->call($client, 'task_done', ['id' => $hers->asString()])['history'],
        );
        self::assertSame('It is Oana\'s and Adara\'s: say who did it.', $this->refused($client, 'task_done', [
            'id' => $theirs->asString(),
        ]));
        self::assertSame(State::Open, $this->task($theirs)->round()->state());

        $told = $this->call($client, 'task_done', [
            'id' => $theirs->asString(),
            'who' => 'adara',
            'on' => '2026-12-19',
            'note' => 'Took an hour',
        ]);

        self::assertSame('done', $told['state']);
        self::assertSame(['Adara'], $told['doneBy']);
        self::assertSame(
            '21.12.2026 12:00 Dragos ticked it for Adara. Done on Saturday 19.12.2026 Took an hour',
            Type\vec(Type\string())->coerce($told['history'])[0],
        );
    }

    public function testATaskThatComesBackShowsItsNextRoundAndOneThatEachHasToDoWaitsForTheLast(): void
    {
        $client = $this->asProgramOf();
        $bins = $this->addAs(
            new Definition(
                'Take out the bins',
                people: $this->people('Dragos', 'Oana'),
                sharing: Sharing::All,
                repeat: new Every(1, Unit::Weeks, Day::fromString(self::TODAY)),
            ),
        );

        $first = $this->call($client, 'task_done', ['id' => $bins->asString()]);

        self::assertSame(
            ['state' => 'open', 'day' => '2026-12-21', 'doneBy' => ['Dragos'], 'stillToDoIt' => ['Oana']],
            self::only($first, 'state', 'day', 'doneBy', 'stillToDoIt'),
        );
        self::assertSame('This person has already done it.', $this->refused($client, 'task_done', [
            'id' => $bins->asString(),
        ]));

        $second = $this->call($client, 'task_done', ['id' => $bins->asString(), 'who' => 'Oana']);

        self::assertSame(
            ['state' => 'open', 'day' => '2026-12-28', 'doneBy' => [], 'stillToDoIt' => ['Dragos', 'Oana']],
            self::only($second, 'state', 'day', 'doneBy', 'stillToDoIt'),
        );
    }

    public function testATaskMovesFromStateToStateAndSaysNoInItsOwnWords(): void
    {
        $client = $this->asProgramOf();
        $parcel = $this->add('Send the parcel')->asString();
        $move = fn(string $to, string $reason = '', ?string $checkAgain = null): array => self::only(
            $this->call($client, 'task_move', [
                'id' => $parcel,
                'to' => $to,
                'reason' => $reason,
                'checkAgain' => $checkAgain,
            ]),
            'state',
            'waitingFor',
            'checkAgain',
        );

        self::assertSame(['state' => 'in-progress', 'waitingFor' => null, 'checkAgain' => null], $move('In-Progress'));
        self::assertSame(
            ['state' => 'waiting', 'waitingFor' => 'For the label', 'checkAgain' => '2026-12-23'],
            $move('waiting', reason: ' For the label ', checkAgain: '2026-12-23'),
        );
        self::assertSame(['state' => 'open', 'waitingFor' => null, 'checkAgain' => null], $move('open'));
        self::assertSame('Only a repeating task can skip a round.', $this->refused($client, 'task_move', [
            'id' => $parcel,
            'to' => 'skipped',
        ]));
        self::assertSame('Only a task that has ended can be reopened.', $this->refused($client, 'task_move', [
            'id' => $parcel,
            'to' => 'reopened',
        ]));
        self::assertSame('closed', $move('closed')['state']);
        self::assertSame('The task has ended: it can be reopened, and nothing else.', $this->refused(
            $client,
            'task_move',
            ['id' => $parcel, 'to' => 'in-progress'],
        ));
        self::assertSame('open', $move('reopened')['state']);
        self::assertSame('A task can not be moved to "finished". There are: in-progress, open, waiting, skipped, closed, reopened, not-done.', $this->refused(
            $client,
            'task_move',
            ['id' => $parcel, 'to' => 'finished'],
        ));
        self::assertSame('reason: This value is too long. It should have 500 characters or less.', $this->refused(
            $client,
            'task_move',
            ['id' => $parcel, 'to' => 'waiting', 'reason' => Str\repeat('a', multiplier: 501)],
        ));
    }

    public function testARoundIsSkippedAndAPartThatWasDoneIsTakenBack(): void
    {
        $client = $this->asProgramOf();
        $bins = $this->addAs(
            new Definition(
                'Take out the bins',
                people: $this->people('Dragos', 'Oana'),
                sharing: Sharing::All,
                repeat: new Every(1, Unit::Weeks, Day::fromString(self::TODAY)),
            ),
        )->asString();

        $this->call($client, 'task_done', ['id' => $bins]);
        $this->call($client, 'task_done', ['id' => $bins, 'who' => 'Oana']);
        self::assertSame('2027-01-04', $this->call($client, 'task_move', ['id' => $bins, 'to' => 'skipped'])['day']);

        $this->call($client, 'task_done', ['id' => $bins, 'who' => 'Oana']);
        $this->call($client, 'task_done', ['id' => $bins]);
        // The round that followed has nothing ticked yet, so there is nothing of mine to take back.
        self::assertSame('This person has not done it, so there is nothing to take back.', $this->refused(
            $client,
            'task_move',
            ['id' => $bins, 'to' => 'not-done'],
        ));

        $this->call($client, 'task_done', ['id' => $bins, 'who' => 'Oana']);
        self::assertSame(['Oana'], $this->call($client, 'task_get', ['id' => $bins])['doneBy']);
        self::assertSame([], $this->call($client, 'task_move', [
            'id' => $bins,
            'to' => 'not-done',
            'who' => 'Oana',
        ])['doneBy']);
    }

    public function testARoundIsHandedToOnePersonAndGivenBack(): void
    {
        $client = $this->asProgramOf();
        $garage = $this->add('Bring the car to the garage')->asString();

        self::assertSame('Adara', $this->call($client, 'task_delegate', [
            'id' => $garage,
            'to' => 'adara',
        ])['delegatedTo']);
        self::assertSame(['Bring the car to the garage'], $this->titlesOf($client, 'Adara'));
        self::assertSame([], $this->titlesOf($client, 'Dragos'));
        self::assertNull($this->call($client, 'task_delegate', ['id' => $garage])['delegatedTo']);
        self::assertSame(['Bring the car to the garage'], $this->titlesOf($client, 'Dragos'));
        self::assertSame('Nobody of the house is called "the garage". There are: Dragos, Oana, Adara, Astrid, Cleaning help.', $this->refused(
            $client,
            'task_delegate',
            ['id' => $garage, 'to' => 'the garage'],
        ));
    }

    public function testACopyIsATaskOfItsOwnWithTheSameStepsAllOpen(): void
    {
        $client = $this->asProgramOf('oana');
        $oven = $this->add('Clean the oven', '2026-12-23 18:00');
        $step = Step\Id::generate();
        $this->send(new AddStep($oven, $step, 'Spray it'));
        $this->call($client, 'task_move', ['id' => $oven->asString(), 'to' => 'in-progress']);

        $copy = $this->call($client, 'task_copy', ['id' => $oven->asString()]);
        $steps = Type\vec(Type\dict(Type\string(), Type\mixed()))->coerce($copy['steps']);

        self::assertNotSame($oven->asString(), $copy['id']);
        self::assertSame(
            [
                'title' => 'Clean the oven',
                'people' => ['Dragos'],
                'state' => 'open',
                'day' => '2026-12-23',
                'time' => '18:00',
            ],
            self::only($copy, 'title', 'people', 'state', 'day', 'time'),
        );
        self::assertSame(['Spray it'], [Type\string()->coerce($steps[0]['title'] ?? '')]);
        self::assertNotSame($step->asString(), $steps[0]['id'] ?? null);
        self::assertSame(['21.12.2026 12:00 Oana made it as a copy of another task.'], $copy['history']);
        self::assertSame(2, Iter\count($this->getContainerService(Rounds::class)->open()));
    }
}
