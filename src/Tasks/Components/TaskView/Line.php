<?php

declare(strict_types=1);

namespace Lares\Tasks\Components\TaskView;

// One line of a task's history, in words.
final readonly class Line
{
    /**
     * @param string $text Who did what.
     * @param list<string> $more What else there is to it: a reason, a note, the day it was really done.
     * @param string $when The moment, as the house writes it.
     */
    public function __construct(
        public string $text,
        public array $more,
        public string $when,
    ) {}
}
