<?php

declare(strict_types=1);

namespace Lares\Training\Model\Session;

// What was done, said by hand: needed only when Garmin does not know it.
final readonly class Done
{
    /**
     * @param null|int $activity The activity in Garmin that is this session, whatever its day and sport say.
     */
    public function __construct(
        public Amount $amount,
        public ?int $heartRate = null,
        public ?int $activity = null,
    ) {}
}
