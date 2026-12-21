<?php

declare(strict_types=1);

namespace Lares\Tasks\Model;

use Lares\Core\Model\Person;
use Lares\Tasks\Model\Filter\Conditions;
use Psl\DateTime\Timestamp;

/**
 * A way of looking at the overview that was given a name, to come back to with one press.
 * It is the household's unless someone keeps it to themselves. It is never changed: one that is wrong is removed and saved anew.
 */
final readonly class Filter
{
    public const int NAME_MAX_LENGTH = 40;

    private string $id;
    private ?string $owner;
    private int $createdAt;

    /**
     * @param non-empty-string $name
     * @param null|Person\Id $owner The one person who sees it. Null: everyone of the house does.
     */
    public function __construct(
        Filter\Id $id,
        private string $name,
        private Conditions $conditions,
        ?Person\Id $owner,
        Timestamp $now,
    ) {
        $this->id = $id->asString();
        $this->owner = $owner?->asString();
        $this->createdAt = $now->getSeconds();
    }

    public function id(): Filter\Id
    {
        return Filter\Id::fromString($this->id);
    }

    /**
     * @return non-empty-string
     */
    public function name(): string
    {
        return $this->name;
    }

    public function conditions(): Conditions
    {
        return $this->conditions;
    }

    public function owner(): ?Person\Id
    {
        return $this->owner === null ? null : Person\Id::fromString($this->owner);
    }

    // Whether that person has it among their filters: the household's, and their own.
    public function isFor(Person\Id $person): bool
    {
        return $this->owner === null || $this->owner === $person->asString();
    }

    public function createdAt(): Timestamp
    {
        return Timestamp::fromParts($this->createdAt);
    }
}
