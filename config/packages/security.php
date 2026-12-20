<?php

declare(strict_types=1);

use Lares\Core\Infrastructure\Security\DeviceAuthenticator;
use Lares\Core\Infrastructure\Security\ProviderConfiguration;
use Lares\Core\Infrastructure\Security\SignedInProvider;
use Symfony\Component\DependencyInjection\Loader\Configurator\App;

return App::config([
    'security' => [
        'providers' => [
            'signed_in' => ['id' => SignedInProvider::class],
        ],
        'firewalls' => [
            'dev' => [
                'pattern' => '^/(_profiler|_wdt|build)/',
                'security' => false,
            ],
            // Nothing is protected yet: the firewall only knows who has signed in.
            'main' => [
                'lazy' => true,
                'provider' => 'signed_in',
                'oidc' => [
                    'login_path' => '/sign-in',
                    'check_path' => '/sign-in/back',
                    'failure_path' => '/sign-in/failed',
                    'default_target_path' => '%core.sign_in.landing%',
                    'always_use_default_target_path' => true,
                    // The ID token always names the person; what the provider's user-info address adds is not relied on.
                    'user_identifier_from_idtoken' => true,
                ],
                // A browser that signed in once shows its own token from then on.
                'custom_authenticators' => [DeviceAuthenticator::class],
                'entry_point' => 'oidc',
                'logout' => [
                    'path' => '/sign-out',
                    'target' => '/',
                ],
            ],
        ],
    ],
    'drenso_oidc' => [
        'clients' => [
            'default' => [
                'well_known_url' => '%core.sign_in.provider_url%',
                'well_known_parser' => ProviderConfiguration::class,
                'client_id' => '%core.sign_in.client_id%',
                'client_secret' => '%core.sign_in.client_secret%',
                'redirect_route' => '/sign-in/back',
                'code_challenge_method' => 'S256',
            ],
        ],
    ],
]);
