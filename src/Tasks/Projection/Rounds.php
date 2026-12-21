<?php

declare(strict_types=1);

namespace Lares\Tasks\Projection;

use Lares\Core\Model\Calendar\Day;
use Lares\Tasks\Model\Round;

interface Rounds
{
    /**
     * @return list<Round> Every round that has not ended, with its task, its steps and its ticks.
     */
    public function open(): array;

    /**
     * @return list<Round> The rounds that were done on that day, as the house counts its days.
     */
    public function doneOn(Day $day): array;
}
