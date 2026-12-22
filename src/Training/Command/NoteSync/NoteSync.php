<?php

declare(strict_types=1);

namespace Lares\Training\Command\NoteSync;

use Lares\Core\Command\Command;
use Lares\Core\Model\Person;
use Lares\Training\Model\Garmin\Part;

// A part of an athlete's Garmin was copied, or was to be and could not.
final readonly class NoteSync implements Command
{
    /**
     * @param bool $done Whether it was copied. There can be a trouble all the same.
     * @param string $trouble The reason by its name. Empty when all is well.
     * @param string $detail What the trouble is about.
     */
    public function __construct(
        public Person\Id $athlete,
        public Part $part,
        public bool $done,
        public string $trouble = '',
        public string $detail = '',
    ) {}
}
