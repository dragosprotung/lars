<?php

declare(strict_types=1);

use Lares\Core\Infrastructure\Doctrine\ClockTimeType;
use Lares\Core\Infrastructure\Doctrine\DayType;
use Lares\Core\Infrastructure\Doctrine\UlidType;
use Lares\Tasks\Infrastructure\Doctrine\ConditionsType;
use Lares\Tasks\Infrastructure\Doctrine\RemindersType;
use Lares\Tasks\Infrastructure\Doctrine\RepeatType;
use Symfony\Component\DependencyInjection\Loader\Configurator\App;

return App::config([
    'doctrine' => [
        'dbal' => [
            'driver' => 'pdo_sqlite',
            // One file for all modules, outside var/ so that folder can be deleted at any time.
            'path' => '%kernel.project_dir%/data/lares.sqlite',
            'types' => [
                UlidType::NAME => UlidType::class,
                DayType::NAME => DayType::class,
                ClockTimeType::NAME => ClockTimeType::class,
                RepeatType::NAME => RepeatType::class,
                RemindersType::NAME => RemindersType::class,
                ConditionsType::NAME => ConditionsType::class,
            ],
        ],
        'orm' => [
            'naming_strategy' => 'doctrine.orm.naming_strategy.underscore_number_aware',
            'controller_resolver' => ['auto_mapping' => false],
            // One entry per module that has a model.
            // The mapping is XML, so a model carries nothing of Doctrine; its tables carry the module's name as a prefix.
            'mappings' => [
                'Core' => [
                    'type' => 'xml',
                    'is_bundle' => false,
                    'dir' => '%kernel.project_dir%/config/mapping/orm/Core',
                    'prefix' => 'Lares\Core\Model',
                ],
                'Home' => [
                    'type' => 'xml',
                    'is_bundle' => false,
                    'dir' => '%kernel.project_dir%/config/mapping/orm/Home',
                    'prefix' => 'Lares\Home\Model',
                ],
                'Tasks' => [
                    'type' => 'xml',
                    'is_bundle' => false,
                    'dir' => '%kernel.project_dir%/config/mapping/orm/Tasks',
                    'prefix' => 'Lares\Tasks\Model',
                ],
            ],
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
