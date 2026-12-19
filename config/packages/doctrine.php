<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\App;

return App::config([
    'doctrine' => [
        'dbal' => [
            'driver' => 'pdo_sqlite',
            // One file for all modules, outside var/ so that folder can be deleted at any time.
            'path' => '%kernel.project_dir%/data/lares.sqlite',
        ],
        'orm' => [
            'naming_strategy' => 'doctrine.orm.naming_strategy.underscore_number_aware',
            'controller_resolver' => ['auto_mapping' => false],
        ],
    ],
    'doctrine_migrations' => [
        'migrations_paths' => [
            'Lares\\Migrations' => '%kernel.project_dir%/migrations',
        ],
        'enable_profiler' => false,
    ],
    'when@test' => [
        'doctrine' => [
            'dbal' => [
                'path' => '%kernel.cache_dir%/lares.sqlite',
            ],
        ],
    ],
]);
