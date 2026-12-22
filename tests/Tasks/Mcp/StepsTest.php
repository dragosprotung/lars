<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Mcp;

use Lares\Tasks\Command\AddStep\AddStep;
use Lares\Tasks\Mcp\Changes;
use Lares\Tasks\Mcp\StepAdd;
use Lares\Tasks\Mcp\StepChange;
use Lares\Tasks\Mcp\StepRemove;
use Lares\Tasks\Model\Step;
use Lares\Tasks\Model\Task;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Str;
use Psl\Type;
use Psl\Vec;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

#[CoversClass(StepAdd::class)]
#[CoversClass(StepChange::class)]
#[CoversClass(StepRemove::class)]
#[CoversClass(Changes::class)]
final class StepsTest extends McpTestCase
{
    public function testAStepIsAddedAfterTheOthers(): void
    {
        $client = $this->asProgramOf();
        $oven = $this->add('Clean the oven', '2026-12-23')->asString();
        $this->call($client, 'step_add', ['task' => $oven, 'title' => ' Spray it ']);

        $answer = $this->call($client, 'step_add', [
            'task' => $oven,
            'title' => 'Wipe it',
            'person' => 'oana',
            'day' => '2026-12-22',
        ]);

        self::assertSame(
            [
                ['title' => 'Spray it', 'person' => null, 'day' => null, 'done' => false],
                ['title' => 'Wipe it', 'person' => 'Oana', 'day' => '2026-12-22', 'done' => false],
            ],
            self::steps($answer),
        );
        self::assertSame('title: This value should not be blank.', $this->refused($client, 'step_add', [
            'task' => $oven,
            'title' => ' ',
        ]));
        self::assertSame('Nobody of the house is called "Bob". There are: Dragos, Oana, Adara, Astrid, Cleaning help.', $this->refused(
            $client,
            'step_add',
            ['task' => $oven, 'title' => 'Dry it', 'person' => 'Bob'],
        ));
        self::assertCount(
            2,
            $this
                ->task(Task\Id::fromString($oven))
                ->round()
                ->steps(),
        );
    }

    public function testOnlyWhatIsGivenOfAStepChangesAndWhatIsGivenEmptyIsTakenAway(): void
    {
        $client = $this->asProgramOf();
        $oven = $this->add('Clean the oven', '2026-12-23');
        $spray = $this->step($oven, 'Spray it');

        $changed = $this->call($client, 'step_change', [
            'task' => $oven->asString(),
            'step' => $spray,
            'person' => 'Oana',
            'day' => '2026-12-22',
        ]);
        self::assertSame(
            [['title' => 'Spray it', 'person' => 'Oana', 'day' => '2026-12-22', 'done' => false]],
            self::steps($changed),
        );

        $emptied = $this->call($client, 'step_change', [
            'task' => $oven->asString(),
            'step' => $spray,
            'title' => 'Spray it well',
            'person' => '',
            'day' => '',
        ]);
        self::assertSame(
            [['title' => 'Spray it well', 'person' => null, 'day' => null, 'done' => false]],
            self::steps($emptied),
        );
        self::assertSame('title: This value is too long. It should have 200 characters or less.', $this->refused(
            $client,
            'step_change',
            [
                'task' => $oven->asString(),
                'step' => $spray,
                'title' => Str\repeat('a', multiplier: 201),
            ],
        ));
    }

    public function testAStepIsMovedToAPlaceAmongTheOthers(): void
    {
        $client = $this->asProgramOf();
        $oven = $this->add('Clean the oven');
        $first = $this->step($oven, 'First');
        $second = $this->step($oven, 'Second');
        $third = $this->step($oven, 'Third');
        $place = fn(string $step, int $at): array => Vec\map(
            self::steps($this->call($client, 'step_change', [
                'task' => $oven->asString(),
                'step' => $step,
                'place' => $at,
            ])),
            static fn(array $one): string => Type\string()->coerce($one['title']),
        );

        self::assertSame(['Third', 'First', 'Second'], $place($third, at: 1));
        self::assertSame(['First', 'Third', 'Second'], $place($third, at: 2));
        self::assertSame(['Third', 'Second', 'First'], $place($first, at: 3));
        self::assertSame(['Third', 'Second', 'First'], $place($second, at: 2));
        self::assertSame('The task has 3 steps: the place is between 1 and 3.', $this->refused($client, 'step_change', [
            'task' => $oven->asString(),
            'step' => $second,
            'place' => 4,
        ]));
    }

    public function testAStepIsTickedForItsPersonAndTheTickTakenBack(): void
    {
        $client = $this->asProgramOf();
        $oven = $this->add('Clean the oven', people: ['Oana']);
        $anyones = $this->step($oven, 'Spray it');
        $this->send(new AddStep($oven, $hers = Step\Id::generate(), 'Wipe it', $this->who('Adara')));
        $ticked = $this->change($client, $oven, $anyones, ['done' => true]);
        self::assertTrue(self::steps($ticked)[0]['done']);
        // The step follows its task, which is one other person's alone: she did it, and I ticked.
        self::assertSame(
            '21.12.2026 12:00 Dragos ticked the step “Spray it” for Oana.',
            Type\vec(Type\string())->coerce($ticked['history'])[0],
        );
        self::assertSame(
            '21.12.2026 12:00 Dragos ticked the step “Wipe it” for Adara.',
            Type\vec(Type\string())->coerce($this->change($client, $oven, $hers->asString(), [
                'done' => true,
            ])['history'])[0],
        );

        $untouched = $this->change($client, $oven, $hers->asString(), ['done' => false]);
        self::assertSame([true, false], Vec\map(self::steps($untouched), static fn(array $one): mixed => $one['done']));

        $mine = $this->change($client, $oven, $hers->asString(), ['done' => true, 'who' => 'me']);
        self::assertSame(
            '21.12.2026 12:00 Dragos did the step “Wipe it”.',
            Type\vec(Type\string())->coerce($mine['history'])[0],
        );
    }

    public function testAStepIsRemovedOnlyWhenItsTitleIsGivenWithItsId(): void
    {
        $client = $this->asProgramOf();
        $oven = $this->add('Clean the oven');
        $spray = $this->step($oven, 'Spray it');
        $wipe = $this->step($oven, 'Wipe it');
        $other = $this->add('Clean the hob');

        self::assertSame('The step with that id is "Spray it", not "Wipe it": nothing was removed.', $this->refused(
            $client,
            'step_remove',
            ['task' => $oven->asString(), 'step' => $spray, 'title' => 'Wipe it'],
        ));
        self::assertSame(
            Str\format('The task has no step with the id "%s".', $spray),
            $this->refused($client, 'step_remove', [
                'task' => $other->asString(),
                'step' => $spray,
                'title' => 'Spray it',
            ]),
        );
        self::assertSame('"the first" is not the id of a step.', $this->refused($client, 'step_remove', [
            'task' => $oven->asString(),
            'step' => 'the first',
            'title' => 'Spray it',
        ]));
        self::assertCount(2, $this->task($oven)->round()->steps());

        $left = $this->call($client, 'step_remove', [
            'task' => $oven->asString(),
            'step' => $spray,
            'title' => ' spray it ',
        ]);

        self::assertSame(
            [$wipe],
            Vec\map(
                Type\vec(Type\dict(Type\string(), Type\mixed()))->coerce($left['steps']),
                static fn(array $one): mixed => $one['id'] ?? null,
            ),
        );
    }

    /**
     * @param array<string, mixed> $with
     *
     * @return array<string, mixed>
     */
    private function change(KernelBrowser $client, Task\Id $task, string $step, array $with): array
    {
        return $this->call($client, 'step_change', ['task' => $task->asString(), 'step' => $step, ...$with]);
    }

    /**
     * @param non-empty-string $title
     */
    private function step(Task\Id $task, string $title): string
    {
        $id = Step\Id::generate();
        $this->send(new AddStep($task, $id, $title));

        return $id->asString();
    }

    /**
     * @param array<string, mixed> $answer
     *
     * @return list<array<string, mixed>> A task's steps without their ids.
     */
    private static function steps(array $answer): array
    {
        return Vec\map(
            Type\vec(Type\dict(Type\string(), Type\mixed()))->coerce($answer['steps'] ?? []),
            static fn(array $step): array => self::without($step, 'id'),
        );
    }
}
