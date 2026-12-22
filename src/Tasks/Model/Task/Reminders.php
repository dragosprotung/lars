<?php

declare(strict_types=1);

namespace Lares\Tasks\Model\Task;

/**
 * When a task reminds its people. A task reminds at the time it is due unless it is told otherwise.
 * Days are counted from a round's date, so they hold for every round of a repeating task.
 */
final readonly class Reminders
{
    /**
     * @param bool $on The one switch: off, and the rest says nothing.
     * @param null|int<1, max> $daysBefore Once, that many days before the date.
     * @param null|int<1, max> $daysAfter Once more, that many days after the date, when it is still not done.
     * @param bool $atStart On the day a task that takes long should start.
     */
    public function __construct(
        public bool $on = true,
        public bool $atDue = true,
        public ?int $daysBefore = null,
        public ?int $daysAfter = null,
        public bool $atStart = false,
    ) {}
}
