<?php

declare(strict_types=1);

use Lares\Core\Command\Command;
use Symfony\Component\DependencyInjection\Loader\Configurator\App;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

use function Symfony\Component\DependencyInjection\Loader\Configurator\env;

return App::config([
    'framework' => [
        'secret' => env('APP_SECRET'),
        'http_method_override' => false,
        'handle_all_throwables' => true,
        'php_errors' => ['log' => true],
        // A 404 is someone's typo or a phone asking for an icon, not an error worth a log line.
        'exceptions' => [
            NotFoundHttpException::class => ['log_level' => 'info'],
        ],
        // A session exists only once someone signs in: Home is drawn without one.
        // Where its file lives is PHP's choice for now, which a new container forgets.
        'session' => [
            'handler_id' => null,
            'cookie_secure' => 'auto',
            'cookie_httponly' => true,
            'cookie_samesite' => 'lax',
        ],
        // Every write is a command, done at once and in one database transaction.
        'messenger' => [
            'default_bus' => 'command.bus',
            'buses' => [
                'command.bus' => [
                    'middleware' => ['doctrine_transaction'],
                    'messages' => Command::class,
                    'unwrap_exceptions' => true,
                ],
                // What runs by the clock is handed to this one by the worker (`--bus=schedule.bus`), with no transaction
                // around it: such a job talks to the world outside, and would keep the database to itself meanwhile.
                // The commands it sends go through the command bus, each in a transaction of its own.
                'schedule.bus' => [],
            ],
        ],
        // Every form is asked whether a page of Lares sent it, which the browser says with each request.
        // Nothing is kept in the session for it, so a page that was open over a deploy can still be used.
        'csrf_protection' => ['stateless_token_ids' => ['submit', 'logout']],
        'form' => ['csrf_protection' => ['token_id' => 'submit']],
        'default_locale' => 'en',
        'enabled_locales' => ['en', 'ro', 'de'],
        // Until a person can choose, the language is the browser's.
        'set_locale_from_accept_language' => true,
        'set_content_language_from_locale' => true,
        'translator' => [
            'fallbacks' => ['en'],
            // One folder per module: each holds that module's keys under its own name.
            'paths' => [
                '%kernel.project_dir%/src/Core/translations',
                '%kernel.project_dir%/src/Home/translations',
                '%kernel.project_dir%/src/Tasks/translations',
                '%kernel.project_dir%/src/Training/translations',
            ],
        ],
    ],
    'when@dev' => [
        'framework' => [
            'profiler' => [
                'enabled' => true,
                // What is asked again and again by itself would push out the requests one is looking for.
                // A login at Garmin is left out for another reason: the profiler writes down what was sent, a password too.
                'excluded_paths' => ['^/health$', '^/_components/Home:Components:Board(/|$)', '^/training/garmin/'],
            ],
        ],
        'web_profiler' => [
            'toolbar' => true,
        ],
    ],
    'when@test' => [
        'framework' => [
            'test' => true,
            'session' => ['storage_factory_id' => 'session.storage.factory.mock_file'],
        ],
    ],
]);
