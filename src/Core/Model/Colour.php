<?php

declare(strict_types=1);

namespace Lares\Core\Model;

// What a person or a tag is told apart by, by name: the look draws each of them for light and for dark.
enum Colour: string
{
    case Slate = 'slate';
    case Red = 'red';
    case Orange = 'orange';
    case Amber = 'amber';
    case Green = 'green';
    case Teal = 'teal';
    case Sky = 'sky';
    case Blue = 'blue';
    case Violet = 'violet';
    case Rose = 'rose';
}
