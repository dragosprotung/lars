<?php

declare(strict_types=1);

namespace Lares\Tasks\Mcp;

use Lares\Core\Model\Household;
use Lares\Core\Model\Person;
use Lares\Tasks\Model\Tag;
use Psl\Dict;
use Psl\Vec;

// The names of the moment, looked up once for an answer that names many people and tags.
final readonly class Book
{
    /** @var array<string, string> */
    private array $tags;

    /**
     * @param list<Tag> $tags
     */
    public function __construct(
        public Household $household,
        array $tags,
    ) {
        $this->tags = Dict\pull(
            $tags,
            static fn(Tag $tag): string => $tag->name(),
            static fn(Tag $tag): string => $tag->id()->asString(),
        );
    }

    // Null for someone the house no longer knows.
    public function person(?Person\Id $id): ?string
    {
        return $id === null ? null : $this->household->person($id->asString())?->name();
    }

    /**
     * @param list<Person\Id> $ids
     *
     * @return list<string>
     */
    public function people(array $ids): array
    {
        return Vec\map($this->household->known($ids), static fn(Person $person): string => $person->name());
    }

    /**
     * @param list<Tag\Id> $ids
     *
     * @return list<string>
     */
    public function tags(array $ids): array
    {
        return Vec\filter_nulls(Vec\map($ids, fn(Tag\Id $id): ?string => $this->tags[$id->asString()] ?? null));
    }
}
