<?php

declare(strict_types=1);

namespace Lares\Tasks\Model\Task;

use Lares\Core\Model\Person;
use Lares\Tasks\Model\Repeat;
use Lares\Tasks\Model\Tag;
use Psl\Vec;

// What a task is, apart from when it is due: what the editor shows and saves in one go.
final readonly class Definition
{
    /**
     * @param non-empty-string $title
     * @param string $notes Markdown.
     * @param list<Person\Id> $people In their order. Nobody means anyone.
     * @param list<Tag\Id> $tags
     * @param null|int<1, max> $takesDays A task that takes long is current that many days before its date.
     */
    public function __construct(
        public string $title,
        public string $notes = '',
        public Priority $priority = Priority::None,
        public array $people = [],
        public Sharing $sharing = Sharing::Any,
        public array $tags = [],
        public ?Repeat $repeat = null,
        public ?int $takesDays = null,
    ) {}

    // Whether the other says the same of a task: the same words, people and tags in the same order, and the same rule.
    public function isSameAs(self $other): bool
    {
        $ids =
            static fn(array $list): array => Vec\map($list, static fn(Person\Id|Tag\Id $id): string => $id->asString());
        $sameRule = $this->repeat === null
            ? $other->repeat === null
            : $other->repeat !== null && $this->repeat->isSameRuleAs($other->repeat);

        return (
            $this->title === $other->title
            && $this->notes === $other->notes
            && $this->priority === $other->priority
            && $this->sharing === $other->sharing
            && $this->takesDays === $other->takesDays
            && $ids($this->people) === $ids($other->people)
            && $ids($this->tags) === $ids($other->tags)
            && $sameRule
        );
    }
}
