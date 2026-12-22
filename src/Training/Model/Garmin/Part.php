<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin;

// What is copied from Garmin, each by itself, so that one that fails does not hold up the others.
enum Part: string
{
    case Wellness = 'wellness';
    case Weight = 'weight';
    case Workouts = 'workouts';
    case Activities = 'activities';
}
