<?php

declare(strict_types=1);

namespace Lares\Home\Model;

use Lares\Home\Model\Tile\Section;

final readonly class Tile
{
    private string $id;

    /**
     * @param non-empty-string $name
     * @param non-empty-string $url
     * @param non-empty-string $icon The hash of its Icon.
     * @param non-empty-string $colour The service's own colour, as #rrggbb: its tile glows in it.
     * @param null|non-empty-string $check The name of its check in the monitoring; without one the tile has no status dot.
     */
    public function __construct(
        Tile\Id $id,
        public string $name,
        public string $url,
        public Section $section,
        public int $position,
        public string $icon,
        public string $colour,
        public ?string $check = null,
    ) {
        $this->id = $id->asString();
    }

    public function id(): Tile\Id
    {
        return Tile\Id::fromString($this->id);
    }
}
