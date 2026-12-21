<?php

declare(strict_types=1);

namespace Lares\Core\Model;

use Psl\Dict;
use Psl\Vec;

// The people of the house together, to look one of them up by an id that a task, a step or an address carries.
final readonly class Household
{
    /**
     * @param array<string, Person> $people By their id, in the order they are listed.
     */
    private function __construct(
        private array $people,
    ) {}

    /**
     * @param list<Person> $people
     */
    public static function of(array $people): self
    {
        return new self(Dict\reindex($people, static fn(Person $person): string => $person->id()->asString()));
    }

    // Null for an id that is nobody's, or nobody's any more.
    public function person(string $id): ?Person
    {
        return $this->people[$id] ?? null;
    }

    /**
     * @param list<Person\Id> $ids
     *
     * @return list<Person> Those of them the house still knows, in the order they were given.
     */
    public function known(array $ids): array
    {
        return Vec\filter_nulls(Vec\map($ids, fn(Person\Id $id): ?Person => $this->person($id->asString())));
    }

    /**
     * @return list<Person> Everyone but that one.
     */
    public function without(Person\Id $one): array
    {
        return Vec\filter(Vec\values($this->people), static fn(Person $person): bool => !$person->id()->equals($one));
    }
}
