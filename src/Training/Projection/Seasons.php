<?php

declare(strict_types=1);

namespace Lares\Training\Projection;

use Lares\Core\Model\Person;
use Lares\Training\Model\Season;

interface Seasons
{
    /**
     * @return list<Season> An athlete's, by name: they are named by their year, so the latest comes last.
     */
    public function of(Person\Id $athlete): array;
}
