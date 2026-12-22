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

    // Whether an activity of it that nobody planned is listed and counted.
    public function isTraining(): bool
    {
        return match ($this) {
            self::Swim, self::Bike, self::Run, self::Strength => true,
            self::Mobility, self::Other => false,
        };
    }

    // The sport it is added up under: what is no training is one.
    public function counted(): self
    {
        return $this->isTraining() ? $this : self::Other;
    }
}
