<?php

declare(strict_types=1);

namespace Lares\Tasks\Model;

use Lares\Core\Model\Calendar\Day;

// When a task comes back. A rule knows days only: the time of day is the task's.
interface Repeat
{
    // The rule's first day after the given one.
    public function after(Day $day): Day;

    // The same rule, counting from another day. A rule that names its days has nothing to count from and stays as it is.
    public function from(Day $day): static;

    // Whether the next round counts from the day this one was done, and not from the day it was due.
    public function countsFromCompletion(): bool;

    // Whether the other is this rule, whatever day either counts from.
    public function isSameRuleAs(self $other): bool;
}
