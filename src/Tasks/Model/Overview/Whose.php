<?php

declare(strict_types=1);

namespace Lares\Tasks\Model\Overview;

use Lares\Core\Model\Person;
use Psl\Iter;

// Whose tasks the overview lists: one's own with what is anyone's, one other person's, or everyone's.
final readonly class Whose
{
    private function __construct(
        private ?Person\Id $person,
        private bool $withAnyones,
    ) {}

    // What is theirs, and what is nobody's in particular.
    public static function mine(Person\Id $me): self
    {
        return new self($me, withAnyones: true);
    }

    // What is that person's, and nothing else.
    public static function of(Person\Id $person): self
    {
        return new self($person, withAnyones: false);
    }

    public static function everyone(): self
    {
        return new self(null, withAnyones: true);
    }

    // The one person the list is about. Null when it is about everyone.
    public function person(): ?Person\Id
    {
        return $this->person;
    }

    /**
     * @param list<Person\Id> $people Whose something is. Nobody means anyone.
     */
    public function sees(array $people): bool
    {
        $person = $this->person;

        if ($person === null) {
            return true;
        }

        if ($people === []) {
            return $this->withAnyones;
        }

        return Iter\any($people, static fn(Person\Id $one): bool => $one->equals($person));
    }
}
