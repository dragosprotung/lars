<?php

declare(strict_types=1);

namespace Lares\Training\Projection;

use Lares\Core\Model\Calendar\Day;
use Lares\Training\Model\Overview;
use Lares\Training\Model\Season;

interface Overviews
{
    // The season as it stands on that day, with everything that is in it.
    public function of(Season $season, Day $today): Overview;
}
