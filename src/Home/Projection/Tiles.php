<?php

declare(strict_types=1);

namespace Lares\Home\Projection;

use Lares\Home\Model\Tile;
use Lares\Home\Model\Tile\Section;

interface Tiles
{
    /**
     * @return list<Tile> in the order of their positions
     */
    public function in(Section $section): array;
}
