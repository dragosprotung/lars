<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Garmin;

use Lares\Core\Model\Calendar\Day;
use Lares\Core\Model\Person;
use Lares\Training\Infrastructure\Fields;
use Lares\Training\Model\Garmin\WeighIn;
use Psl\Type;

// A weight as the bridge to Garmin writes it.
final readonly class WeighInEntry
{
    public static function read(Fields $entry, Person\Id $athlete): WeighIn
    {
        return new WeighIn(
            $athlete,
            $entry->made('date', Day::fromString(...)),
            $entry->take('kg', Type\float()),
            $entry->number('bodyFatPct'),
            $entry->text('source'),
        );
    }
}
