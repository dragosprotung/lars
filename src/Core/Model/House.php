<?php

declare(strict_types=1);

namespace Lares\Core\Model;

use Psl\DateTime\Timezone;

// What is true of the house as a whole. A setting once there are settings.
final readonly class House
{
    public const Timezone TIMEZONE = Timezone::EuropeBerlin;
}
