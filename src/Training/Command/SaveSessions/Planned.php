<?php

declare(strict_types=1);

namespace Lares\Training\Command\SaveSessions;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Session;
use Lares\Training\Model\Session\Definition;
use Lares\Training\Model\Session\Done;

// One session as it is to be, whether it is there already or new.
final readonly class Planned
{
    /**
     * @param null|int<1, max> $place Where it stands among the sessions of its day. Null leaves it where it is, or puts one that comes to the day last.
     * @param null|Done $done What is said by hand to be done.
     */
    public function __construct(
        public Session\Id $id,
        public Day $day,
        public ?int $place,
        public Definition $definition,
        public ?Done $done = null,
        public bool $skipped = false,
    ) {}
}
