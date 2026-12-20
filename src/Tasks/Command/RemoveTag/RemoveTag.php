<?php

declare(strict_types=1);

namespace Lares\Tasks\Command\RemoveTag;

use Lares\Core\Command\Command;
use Lares\Tasks\Model\Tag;

// Someone removed a tag: it is gone for everyone, and from every task that had it.
final readonly class RemoveTag implements Command
{
    public function __construct(
        public Tag\Id $tag,
    ) {}
}
