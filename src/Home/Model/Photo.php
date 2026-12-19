<?php

declare(strict_types=1);

namespace Lares\Home\Model;

use Lares\Home\Model\Photo\Source;

// A photo of the family's library that Home may show today.
final readonly class Photo
{
    /**
     * @param non-empty-string $id
     * @param null|non-empty-string $taken The day it was taken, as yyyy-mm-dd, in the time of the place it was taken at.
     */
    public function __construct(
        public string $id,
        public Source $source,
        public ?string $taken,
        public bool $portrait,
    ) {}
}
