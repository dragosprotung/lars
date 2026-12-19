<?php

declare(strict_types=1);

namespace Lares\Home\Projection;

use Lares\Home\Model\Photo;
use Lares\Home\Projection\Photos\Preview;

interface Photos
{
    /**
     * Today's photos: the ones taken on this day in earlier years, or landscapes when the day has none.
     * Empty when the library does not answer or is not set up.
     *
     * @return list<Photo>
     */
    public function today(): array;

    /**
     * One of today's at random, and never the one already on screen unless it is the only one.
     */
    public function pick(?string $not = null): ?Photo;

    /**
     * Only one of today's is found, so the page can not be used to browse the library.
     */
    public function find(string $id): ?Photo;

    public function place(Photo $photo): ?string;

    public function preview(Photo $photo): ?Preview;
}
