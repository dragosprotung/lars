<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\ChangeTag;

use Lares\Core\Command\Command;
use Lares\Tasks\Model\Tag;
use Lares\Tasks\Model\Tag\Colour;

// Someone gave a tag another name or another colour.
final readonly class ChangeTag implements Command
{
    /**
     * @param non-empty-string $name
     */
    public function __construct(
        public Tag\Id $tag,
        public string $name,
        public Colour $colour,
    ) {}
}
