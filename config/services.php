<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\App;

return App::config([
    'parameters' => [
        // The family's photo library. Without an address Home shows its own picture.
        'env(IMMICH_URL)' => '',
        'env(IMMICH_API_KEY)' => '',
        'home.immich.url' => '%env(IMMICH_URL)%',
        'home.immich.key' => '%env(IMMICH_API_KEY)%',
    ],
    'services' => [
        '_defaults' => [
            'autowire' => true,
            'autoconfigure' => true,
        ],
        'Lares\\' => [
            'resource' => '../src/',
            'exclude' => [
                '../src/Kernel.php',
                // Models and read models are values, made with `new`, never services.
                '../src/*/Model/',
                '../src/*/Projection/*/*',
            ],
        ],
    ],
    'when@test' => [
        'parameters' => [
            // The tests never ask a library, whatever the machine's settings say.
            'home.immich.url' => '',
            'home.immich.key' => '',
        ],
    ],
]);
