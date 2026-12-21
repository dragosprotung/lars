<?php

declare(strict_types=1);

namespace Lares\Core\Components;

use Lares\Core\Model\Colour;
use Lares\Core\Model\Person;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

// A person drawn small: their initials on their colour.
#[AsTwigComponent]
final class Avatar
{
    public string $name = '';
    public Colour $colour = Colour::Slate;

    public function initials(): string
    {
        return Person::initialsOf($this->name);
    }
}
