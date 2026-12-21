<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Command;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Colour;
use Lares\Tasks\Command\AddTag\AddTag;
use Lares\Tasks\Command\AddTag\AddTagHandler;
use Lares\Tasks\Command\ChangeTag\ChangeTag;
use Lares\Tasks\Command\ChangeTag\ChangeTagHandler;
use Lares\Tasks\Command\EditTask\EditTask;
use Lares\Tasks\Command\RemoveTag\RemoveTag;
use Lares\Tasks\Command\RemoveTag\RemoveTagHandler;
use Lares\Tasks\Infrastructure\Repository\Tasks as TasksRepository;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Model\Task;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Repository\Tags;
use Lares\Tasks\Repository\Tasks;
use PHPUnit\Framework\Attributes\CoversClass;
use Psl\Vec;

#[CoversClass(AddTagHandler::class)]
#[CoversClass(ChangeTagHandler::class)]
#[CoversClass(RemoveTagHandler::class)]
#[CoversClass(TasksRepository::class)]
final class TagCommandsTest extends CommandTestCase
{
    public function testATagIsAddedAndChanged(): void
    {
        $id = Tag\Id::generate();

        $this->send(new AddTag($id, 'Car', Colour::Teal));
        self::assertSame('Car', $this->tag($id)?->name());
        self::assertSame(Colour::Teal, $this->tag($id)?->colour());

        $this->send(new ChangeTag($id, 'Cars', Colour::Rose));
        self::assertSame('Cars', $this->tag($id)?->name());
        self::assertSame(Colour::Rose, $this->tag($id)?->colour());
    }

    public function testChangingOrRemovingATagThatIsNotThereIsNoError(): void
    {
        $this->send(new ChangeTag(Tag\Id::generate(), 'Car', Colour::Teal));
        $this->send(new RemoveTag(Tag\Id::generate()));

        self::assertSame(0, $this->rows('tasks_tag'));
    }

    public function testARemovedTagIsGoneFromEveryTaskThatHadIt(): void
    {
        self::itIs('2026-12-01');
        [$car, $house] = [Tag\Id::generate(), Tag\Id::generate()];
        $this->send(new AddTag($car, 'Car', Colour::Teal));
        $this->send(new AddTag($house, 'House', Colour::Amber));
        $both = $this->tagged($car, $house);
        $onlyCar = $this->tagged($car);
        $onlyHouse = $this->tagged($house);

        self::assertCount(2, $this->getContainerService(Tasks::class)->tagged($car));

        $this->send(new RemoveTag($car));

        self::assertNull($this->tag($car));
        self::assertSame('House', $this->tag($house)?->name());
        self::assertSame([$house->asString()], $this->tagsOf($both));
        self::assertSame([], $this->tagsOf($onlyCar));
        self::assertSame([$house->asString()], $this->tagsOf($onlyHouse));
        self::assertSame([], $this->getContainerService(Tasks::class)->tagged($car));
    }

    private function tag(Tag\Id $id): ?Tag
    {
        return $this->getContainerService(Tags::class)->find($id);
    }

    private function tagged(Tag\Id ...$tags): Task\Id
    {
        $id = $this->add();
        $this->send(
            new EditTask(
                $id,
                new Definition('Tagged', tags: Vec\values($tags)),
                Day::fromString('2026-12-12'),
                null,
                $this->dragos,
            ),
        );

        return $id;
    }

    /**
     * @return list<string>
     */
    private function tagsOf(Task\Id $id): array
    {
        return Vec\map($this->task($id)->definition()->tags, static fn(Tag\Id $tag): string => $tag->asString());
    }
}
