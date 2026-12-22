<?php

declare(strict_types=1);

namespace Lares\Training\Command\RemoveRace;

use Lares\Core\Command\Command;
use Lares\Training\Model\Race;

// A race goes from its season. A goal that was about it stays, and is about no race any more.
final readonly class RemoveRace implements Command
{
    public function __construct(
        public Race\Id $race,
    ) {}
}
