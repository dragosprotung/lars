<?php

declare(strict_types=1);

namespace Lares\Home\Projection;

interface Checks
{
    /**
     * Whether each check of the monitoring passed the last time it ran, by its name.
     * Empty when the monitoring does not answer or is not set up.
     *
     * @return array<string, bool>
     */
    public function latest(): array;
}
