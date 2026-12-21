<?php

declare(strict_types=1);

namespace Lares\Tasks;

use Lares\Core\Navigation\Entry;
use Lares\Core\Navigation\Provider;
use Override;

final readonly class Navigation implements Provider
{
    #[Override]
    public function entry(): Entry
    {
        return new Entry(route: 'tasks', label: 'tasks.navigation', icon: 'lucide:list-checks', position: 10);
    }
}
