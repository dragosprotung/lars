<?php

declare(strict_types=1);

namespace Lares\Training\Model\Session;

use Lares\Training\Model\Sport;

// What a session is, apart from its day.
final readonly class Definition
{
    /**
     * @param null|Amount $planned Null for one that was not planned.
     * @param null|GarminWorkout|ZwiftWorkout $workout Without one the session is a draft.
     */
    public function __construct(
        public Sport $sport,
        public string $title = '',
        public ?Amount $planned = null,
        public GarminWorkout|ZwiftWorkout|null $workout = null,
        public string $notes = '',
    ) {}
}
