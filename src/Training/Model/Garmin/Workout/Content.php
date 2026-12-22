<?php

declare(strict_types=1);

namespace Lares\Training\Model\Garmin\Workout;

// What a workout is in Garmin at the moment.
final readonly class Content
{
    /**
     * @param string $sport As Garmin calls it: swimming, strength_training.
     * @param string $updated When it was last changed in Garmin, as Garmin writes it: only ever compared with itself.
     * @param list<Step> $steps
     */
    public function __construct(
        public string $name,
        public string $sport,
        public string $updated,
        public array $steps,
        public string $description = '',
        public ?float $metres = null,
        public ?float $seconds = null,
        public ?float $poolMetres = null,
    ) {}
}
