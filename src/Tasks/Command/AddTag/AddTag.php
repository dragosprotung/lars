<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\AddTag;

use Lares\Core\Command\Command;
use Lares\Core\Model\Colour;
use Lares\Tasks\Model\Tag;

// Someone added a tag, for everyone.
final readonly class AddTag implements Command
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
