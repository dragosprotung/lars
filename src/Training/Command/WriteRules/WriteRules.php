<?php

declare(strict_types=1);

namespace Lares\Training\Command\WriteRules;

use Lares\Core\Command\Command;
use Lares\Core\Model\Person;

// The rules an athlete's training is planned by are written anew, and take the place of the version before.
final readonly class WriteRules implements Command
{
    /**
     * @param int<0, max> $basedOn The version it was written from. 0 when there was none.
     * @param non-empty-string $text
     * @param non-empty-string $reason
     */
    public function __construct(
        public Person\Id $athlete,
        public int $basedOn,
        public string $text,
        public string $reason,
    ) {}
}
