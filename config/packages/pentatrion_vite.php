<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\App;

return App::config([
    'when@test' => [
        // The tests render pages without a build or a dev server: this folder holds an entry list with nothing in it.
        'pentatrion_vite' => [
            'public_directory' => 'tests/fixtures/vite',
        ],
    ],
]);
