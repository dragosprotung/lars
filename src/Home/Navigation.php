<?php

declare(strict_types=1);

namespace Lares\Home;

use Lares\Core\Navigation\Entry;
use Lares\Core\Navigation\Provider;
use Override;

final readonly class Navigation implements Provider
{
    #[Override]
    public function entry(): Entry
    {
        return new Entry(route: 'home', label: 'home.navigation', icon: 'lucide:house', position: 0, open: true);
    }
}
