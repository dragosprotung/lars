<?php

declare(strict_types=1);

use Lares\Core\Infrastructure\Security\AccessTokenAuthenticator;
use Lares\Core\Infrastructure\Security\DeviceAuthenticator;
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
                // The code flow with PKCE, state and nonce, and the ID token's signature checked against the provider's keys.
                'oidc_login' => [
                    'provider_uri' => '%core.sign_in.issuer%',
                    'client_id' => '%core.sign_in.client_id%',
                    'client_authentication' => ['client_secret_basic' => '%core.sign_in.client_secret%'],
                    'check_path' => '/sign-in/back',
                    'failure_path' => '/sign-in/failed',
                    // Back to the screen that was asked for; without one, to Home.
                    'default_target_path' => '/',
                    // The ID token always names the person; what the provider's user-info address adds is not relied on.
                    'user_data_source' => 'id_token',
                    // The provider's clock and ours may be this many seconds apart. Without it, one second is too many.
                    'allowed_time_drift' => 60,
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
    'when@test' => [
        'security' => [
            'firewalls' => [
                'main' => [
                    // The tests sign in against a stand-in provider, which answers from memory.
                    'oidc_login' => ['http_client' => 'Lares\\Tests\\Core\\SignIn\\StandInProvider'],
                ],
            ],
        ],
    ],
]);
