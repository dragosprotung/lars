<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\App;

return App::config([
    // Where `ux:install` puts a recipe, and so the name its components call each other by.
    'ux_toolkit' => [
        'components' => [
            'dir' => 'src',
            'subdirectory' => 'Core/Toolkit',
        ],
        'controllers' => [
            'dir' => 'assets/toolkit/controllers',
        ],
    ],
]);
