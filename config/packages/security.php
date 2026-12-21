<?php

declare(strict_types=1);

use Lares\Core\Infrastructure\Security\AccessTokenAuthenticator;
use Lares\Core\Infrastructure\Security\DeviceAuthenticator;
use Lares\Core\Infrastructure\Security\ProviderConfiguration;
use Lares\Core\Infrastructure\Security\SignedInProvider;
use Lares\Core\Infrastructure\Security\SignInFirst;
use Symfony\Component\DependencyInjection\Loader\Configurator\App;

return App::config([
    'security' => [
        'providers' => [
            'signed_in' => ['id' => SignedInProvider::class],
        ],
        'firewalls' => [
            'dev' => [
                'pattern' => '^/(_profiler|_wdt|build|_error)/',
                'security' => false,
            ],
            // What a program asks: it shows a person's token with every request and gets no session.
            'programs' => [
                'pattern' => '^/mcp(/|$)',
                'stateless' => true,
                'provider' => 'signed_in',
                'custom_authenticators' => [AccessTokenAuthenticator::class],
                'entry_point' => AccessTokenAuthenticator::class,
            ],
            'main' => [
                'lazy' => true,
                'provider' => 'signed_in',
                'oidc' => [
                    'login_path' => '/sign-in',
                    'check_path' => '/sign-in/back',
                    'failure_path' => '/sign-in/failed',
                    // Back to the screen that was asked for; without one, to the landing.
                    'default_target_path' => '%core.sign_in.landing%',
                    // The ID token always names the person; what the provider's user-info address adds is not relied on.
                    'user_identifier_from_idtoken' => true,
                ],
                // A browser that signed in once shows its own token from then on.
                'custom_authenticators' => [DeviceAuthenticator::class],
                'entry_point' => SignInFirst::class,
                // Signing out is a form with a token, so that no other site can do it for someone.
                'logout' => [
                    'path' => '/sign-out',
                    'target' => '/',
                    'enable_csrf' => true,
                ],
            ],
        ],
        // Closed unless opened: an address needs a signed-in person unless it is listed here.
        // A module with a screen for everyone at home adds its addresses, as Home does; everything else needs no line.
        'access_control' => [
            ['path' => '^/health$', 'roles' => 'PUBLIC_ACCESS'],
            ['path' => '^/sign-(in|out)(/|$)', 'roles' => 'PUBLIC_ACCESS'],
            // What the installed app shows when Lares can not be reached; it is fetched before anyone signs in.
            ['path' => '^/offline$', 'roles' => 'PUBLIC_ACCESS'],
            // Home: the page, its tiles' icons, and the refresh of its status.
            ['path' => '^/$', 'roles' => 'PUBLIC_ACCESS'],
            ['path' => '^/home/icon/', 'roles' => 'PUBLIC_ACCESS'],
            ['path' => '^/_components/Home:Components:Board(/|$)', 'roles' => 'PUBLIC_ACCESS'],
            ['path' => '^/', 'roles' => 'ROLE_MEMBER'],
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
