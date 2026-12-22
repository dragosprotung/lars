<?php

declare(strict_types=1);

namespace Lares\Training\Model\Race;

enum Priority: string
{
    // The one the plan peaks for.
    case A = 'A';
    // A tune-up.
    case B = 'B';
    // Raced as training.
    case C = 'C';
}
