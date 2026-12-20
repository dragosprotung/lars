<?php

declare(strict_types=1);

namespace Lares\Tasks\Model;

use Lares\Tasks\Model\Tag\Colour;

// A word tasks are found by. Tags are the same for everyone, and a task has any number of them.
final class Tag
{
    public const int NAME_MAX_LENGTH = 40;

    private string $id;

    /**
     * @param non-empty-string $name
     */
    public function __construct(
        Tag\Id $id,
        private string $name,
        private Colour $colour,
    ) {
        $this->id = $id->asString();
    }

    public function id(): Tag\Id
    {
        return Tag\Id::fromString($this->id);
    }

    /**
     * @return non-empty-string
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * @param non-empty-string $name
     */
    public function rename(string $name): void
    {
        $this->name = $name;
    }

    public function colour(): Colour
    {
        return $this->colour;
    }

    public function paint(Colour $colour): void
    {
        $this->colour = $colour;
    }
}
