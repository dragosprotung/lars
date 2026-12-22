<?php

declare(strict_types=1);

namespace Lares\Training\Model\Race;

enum Discipline: string
{
    case Triathlon = 'tri';
    case Duathlon = 'duathlon';
    case Aquathlon = 'aquathlon';
    case Run = 'run';
    case Bike = 'bike';
    case Swim = 'swim';
    case Other = 'other';
}
