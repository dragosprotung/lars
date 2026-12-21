<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Mcp;

use Lares\Core\Model\Colour;
use Lares\Tasks\Mcp\Names;
use Lares\Tasks\Mcp\TagAdd;
use Lares\Tasks\Mcp\TagChange;
use Lares\Tasks\Mcp\TagRemove;
use Lares\Tasks\Mcp\TaskDelete;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Projection\Rounds;
use Lares\Tasks\Repository\Tasks;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Str;

#[CoversClass(TagAdd::class)]
#[CoversClass(TagChange::class)]
#[CoversClass(TagRemove::class)]
#[CoversClass(TaskDelete::class)]
#[CoversClass(Names::class)]
final class TagsAndDeletingTest extends McpTestCase
{
    public function testATagIsMadeOnPurposeAndNoTwoHaveOneName(): void
    {
        $client = $this->asProgramOf();
        $this->tag('Kitchen');

        self::assertSame(
            ['tags' => [['name' => 'Garden', 'colour' => 'teal'], ['name' => 'Kitchen', 'colour' => 'green']]],
            $this->call($client, 'tag_add', ['name' => ' Garden ', 'colour' => 'Teal']),
        );
        self::assertSame(['name' => 'Car', 'colour' => 'slate'], $this->call($client, 'tag_add', [
            'name' => 'Car',
        ])['tags'][0] ?? null);
        self::assertSame('There is a tag "Kitchen" already.', $this->refused($client, 'tag_add', [
            'name' => 'kitchen',
        ]));
        self::assertSame('name: This value should not be blank.', $this->refused($client, 'tag_add', ['name' => ' ']));
        self::assertSame('name: This value is too long. It should have 40 characters or less.', $this->refused(
            $client,
            'tag_add',
            ['name' => Str\repeat('a', multiplier: 41)],
        ));
        self::assertSame('"pink" is no colour. There are: slate, red, orange, amber, green, teal, sky, blue, violet, rose.', $this->refused(
            $client,
            'tag_add',
            ['name' => 'Bath', 'colour' => 'pink'],
        ));
        // A task can have it from then on.
        self::assertSame(['Garden'], $this->call($client, 'task_add', [
            'title' => 'Cut the hedge',
            'tags' => ['garden'],
        ])['tags']);
    }

    public function testATagGetsAnotherNameOrColourOnEveryTaskThatHasIt(): void
    {
        $client = $this->asProgramOf();
        $kitchen = $this->tag('Kitchen');
        $this->tag('House', Colour::Blue);
        $oven = $this->addAs(new Definition('Clean the oven', tags: [$kitchen]));

        self::assertSame(
            ['tags' => [['name' => 'Cooking', 'colour' => 'green'], ['name' => 'House', 'colour' => 'blue']]],
            $this->call($client, 'tag_change', ['name' => 'kitchen', 'newName' => 'Cooking']),
        );
        self::assertSame(['Cooking'], $this->call($client, 'task_get', ['id' => $oven->asString()])['tags']);
        self::assertSame(['name' => 'Cooking', 'colour' => 'amber'], $this->call($client, 'tag_change', [
            'name' => 'Cooking',
            'colour' => 'amber',
        ])['tags'][0] ?? null);
        // Its own name in another case is no other tag's.
        self::assertSame(['name' => 'COOKING', 'colour' => 'amber'], $this->call($client, 'tag_change', [
            'name' => 'Cooking',
            'newName' => 'COOKING',
        ])['tags'][0] ?? null);
        self::assertSame('There is a tag "House" already.', $this->refused($client, 'tag_change', [
            'name' => 'Cooking',
            'newName' => 'house',
        ]));
        self::assertSame('There is no tag "Kitchen". There are: COOKING, House.', $this->refused(
            $client,
            'tag_change',
            ['name' => 'Kitchen', 'colour' => 'red'],
        ));
    }

    public function testATagIsRemovedFromEveryTaskAndTheTasksStay(): void
    {
        $client = $this->asProgramOf();
        $kitchen = $this->tag('Kitchen');
        $house = $this->tag('House', Colour::Blue);
        $oven = $this->addAs(new Definition('Clean the oven', tags: [$kitchen, $house]));
        $this->addAs(new Definition('Clean the hob', tags: [$kitchen]));

        self::assertSame(
            ['removed' => 'Kitchen', 'tasksThatHadIt' => 2, 'tags' => [['name' => 'House', 'colour' => 'blue']]],
            $this->call($client, 'tag_remove', ['name' => 'kitchen']),
        );
        self::assertSame(['House'], $this->call($client, 'task_get', ['id' => $oven->asString()])['tags']);
        self::assertCount(2, $this->getContainerService(Rounds::class)->open());
        self::assertSame('There is no tag "Kitchen". There are: House.', $this->refused($client, 'tag_remove', [
            'name' => 'Kitchen',
        ]));
    }

    public function testATaskIsDeletedOnlyWhenItsTitleIsGivenWithItsId(): void
    {
        $client = $this->asProgramOf();
        $oven = $this->add('Clean the oven');
        $hob = $this->add('Clean the hob');

        self::assertSame('The task with that id is "Clean the oven", not "Clean the hob": nothing was deleted.', $this->refused(
            $client,
            'task_delete',
            ['id' => $oven->asString(), 'title' => 'Clean the hob'],
        ));
        self::assertNotNull($this->getContainerService(Tasks::class)->find($oven));

        self::assertSame(['deleted' => 'Clean the oven'], $this->call($client, 'task_delete', [
            'id' => $oven->asString(),
            'title' => ' clean the OVEN ',
        ]));
        self::assertNull($this->getContainerService(Tasks::class)->find($oven));
        self::assertNotNull($this->getContainerService(Tasks::class)->find($hob));
        self::assertSame(
            Str\format('There is no task with the id "%s".', $oven->asString()),
            $this->refused($client, 'task_delete', ['id' => $oven->asString(), 'title' => 'Clean the oven']),
        );
    }
}
