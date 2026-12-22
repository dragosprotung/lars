<?php

declare(strict_types=1);

namespace Lares\Training\Model\Season\Week;

enum Type: string
{
    case Load = 'load';
    case Recovery = 'recovery';
    case Test = 'test';
    case Taper = 'taper';
    case Race = 'race';
    case RecoveryAfterRace = 'recovery-after-race';

    // Whether it is a week of little load.
    public function isEasy(): bool
    {
        return match ($this) {
            self::Recovery, self::Test, self::RecoveryAfterRace => true,
            self::Load, self::Taper, self::Race => false,
        };
    }
}
