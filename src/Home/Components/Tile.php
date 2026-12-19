<?php

declare(strict_types=1);

namespace Lares\Home\Components;

use Lares\Home\Model;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

#[AsTwigComponent]
final class Tile
{
    public Model\Tile $tile;

    // From 0, counted across both sections: it numbers the keys.
    public int $position = 0;

    public bool $small = false;

    // The first ten get a number key, in keyboard order: 1 to 9, then 0.
    public function key(): ?int
    {
        return match (true) {
            $this->position < 9 => $this->position + 1,
            $this->position === 9 => 0,
            default => null,
        };
    }
}
