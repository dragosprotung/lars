<?php

declare(strict_types=1);

namespace Lares\Core\Settings;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

// A module puts a card of its own among a person's settings by having one service of this kind.
#[AutoconfigureTag]
interface Card
{
    /**
     * @return null|non-empty-string The Twig component that draws it. Null when there is nothing to set for now.
     */
    public function component(): ?string;
}
