<?php

declare(strict_types=1);

namespace Lares\Core\Navigation;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

// A module is listed in the frame by having one service of this kind.
#[AutoconfigureTag]
interface Provider
{
    // Null when the module has nothing for whoever is looking.
    public function entry(): ?Entry;
}
