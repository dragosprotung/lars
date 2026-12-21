<?php

declare(strict_types=1);

namespace Lares\Tests\Tasks\Screen;

use Lares\Core\Model\Colour;
use Lares\Tasks\Command\AddTag\AddTag;
use Lares\Tasks\Components\TagForm;
use Lares\Tasks\Components\TagList;
use Lares\Tasks\Form\TagDraft;
use Lares\Tasks\Form\TagDraftType;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Model\Task\Definition;
use Lares\Tasks\Projection\Tags;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;

#[CoversClass(TagForm::class)]
#[CoversClass(TagList::class)]
#[CoversClass(TagDraft::class)]
#[CoversClass(TagDraftType::class)]
final class TagsTest extends ScreenTestCase
{
    public function testTheTagsHaveAScreenOfTheirOwnWithAFormForEachAndOneForANewTag(): void
    {
        $client = $this->asDragos();
        $this->send(new AddTag(Tag\Id::generate(), 'Kitchen', Colour::Amber));
        $this->send(new AddTag(Tag\Id::generate(), 'Car', Colour::Blue));

        $page = $client->request('GET', '/tasks/tags');

        self::assertResponseStatusCode($client->getResponse(), 200);
        self::assertSame('Tags', $page->filter('turbo-frame#tasks-task .task-title')->text());
        self::assertSame(['Car', 'Kitchen', ''], $page->filter('input[name="tag_draft[name]"]')->extract(['value']));
        self::assertSame(
            ['blue', 'amber', 'slate'],
            $page->filter('input[name="tag_draft[colour]"][checked]')->extract(['value']),
        );
    }

    public function testATagIsAddedAndANameThatIsTakenIsRefused(): void
    {
        $client = $this->asDragos();

        $answer = $this->press($client, $this->forms($client)->last(), 'save', [
            'tag_draft.name' => '  Garden ',
            'tag_draft.colour' => 'green',
        ]);

        self::assertSame(['Garden' => Colour::Green], $this->tags());
        self::assertSame(['Tag added.', 'sheet:done'], Shown::said($answer));
        self::assertStringContainsString('tags:changed', (string) $answer->getContent());

        $taken = $this->press($client, $this->forms($client)->last(), 'save', ['tag_draft.name' => 'garden']);

        self::assertSame(422, $taken->getStatusCode());
        self::assertStringContainsString(
            'There is a tag of that name already.',
            new Crawler((string) $taken->getContent())->text(),
        );
        self::assertCount(1, $this->tags());

        $empty = $this->press($client, $this->forms($client)->last(), 'save', ['tag_draft.name' => ' ']);
        self::assertSame(422, $empty->getStatusCode());
    }

    public function testATagIsRenamedRecolouredAndRemovedFromEveryTaskThatHasIt(): void
    {
        $client = $this->asDragos();
        [$kitchen, $car] = [Tag\Id::generate(), Tag\Id::generate()];
        $this->send(new AddTag($kitchen, 'Kitchen', Colour::Amber));
        $this->send(new AddTag($car, 'Car', Colour::Blue));
        $task = $this->addAs(new Definition('Descale the machine', tags: [$kitchen, $car]));

        $form = $this->forms($client)->eq(1);
        $this->press($client, $form, 'save', ['tag_draft.name' => 'Cooking', 'tag_draft.colour' => 'rose']);
        self::assertSame(['Car' => Colour::Blue, 'Cooking' => Colour::Rose], $this->tags());

        // Its own name is not taken by itself.
        $same = $this->press($client, $this->forms($client)->eq(1), 'save', ['tag_draft.colour' => 'teal']);
        self::assertSame(200, $same->getStatusCode());
        self::assertSame(Colour::Teal, $this->tags()['Cooking']);

        $removed = $this->press($client, $this->forms($client)->eq(1), 'remove');
        self::assertSame(['Tag removed.'], Shown::said($removed));
        self::assertSame(['Car' => Colour::Blue], $this->tags());
        self::assertCount(1, $this->task($task)->definition()->tags);
        self::assertTrue($this->task($task)->definition()->tags[0]->equals($car));
    }

    private function forms(KernelBrowser $client): Crawler
    {
        return $client->request('GET', '/tasks/tags')->filter('[data-live-name-value="Tasks:Components:TagForm"]');
    }

    /**
     * @return array<string, Colour>
     */
    private function tags(): array
    {
        $tags = [];

        foreach ($this->getContainerService(Tags::class)->all() as $tag) {
            $tags[$tag->name()] = $tag->colour();
        }

        return $tags;
    }
}
