<?php

declare(strict_types=1);

namespace Lares\Training\Command\RemoveSessions;

use Lares\Core\Command\Command;
use Lares\Training\Model\Session;

// Sessions go from their season for good, all of them at once.
final readonly class RemoveSessions implements Command
{
    /**
     * @param list<Session\Id> $sessions
     */
    public function __construct(
        public array $sessions,
    ) {}
}
