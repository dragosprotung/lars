<?php

declare(strict_types=1);

namespace Lares\Training\Infrastructure\Import;

use Lares\Training\Model\Race;
use Lares\Training\Model\Season;
use Lares\Training\Model\Session;

// One `plan.json` of the old platform, as the models it becomes.
final readonly class Plan
{
    /**
     * @param list<Race> $races
     * @param list<Session> $sessions
     */
    public function __construct(
        public Season $season,
        public array $races,
        public array $sessions,
    ) {}
}
