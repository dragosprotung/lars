<?php

declare(strict_types=1);

namespace Lares\Training\Model;

enum Sport: string
{
    case Swim = 'swim';
    case Bike = 'bike';
    case Run = 'run';
    case Strength = 'strength';
    case Mobility = 'mobility';
    case Other = 'other';
}
