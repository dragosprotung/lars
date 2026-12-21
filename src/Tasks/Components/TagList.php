<?php

declare(strict_types=1);

namespace Lares\Tasks\Components;

use Lares\Tasks\Model\Tag;
use Lares\Tasks\Projection\Tags;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveListener;
use Symfony\UX\LiveComponent\DefaultActionTrait;

// The tags' own screen: every tag with its form, and one for a new tag. It is drawn again when a tag is added or goes.
#[AsLiveComponent]
final class TagList
{
    use DefaultActionTrait;

    public function __construct(
        private readonly Tags $tags,
    ) {}

    /**
     * @return list<Tag>
     */
    public function tags(): array
    {
        return $this->tags->all();
    }

    #[LiveListener('tags:changed')]
    public function changed(): void {}
}
