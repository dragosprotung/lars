<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\App;

return App::config([
    'ux_icons' => [
        // Every icon is a file under assets/icons/, so nothing is fetched while a page renders.
        // Turning Iconify off only drops the on-demand registry; `ux:icons:import` keeps working.
        'iconify' => ['enabled' => false, 'on_demand' => false],
    ],
]);
