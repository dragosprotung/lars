<?php

declare(strict_types=1);

namespace Lares\Training\Model\Season;

use Lares\Training\Model\Race;

final readonly class Goal
{
    /**
     * @param non-empty-string $goal
     * @param string $metric What says that it is reached: "sub 5:00:00".
     * @param null|Race\Id $race The race it is about, if it is about one.
     */
    public function __construct(
        public string $goal,
        public string $metric = '',
        public ?Race\Id $race = null,
    ) {}
}
