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
        // The monitoring. Without an address no service's state is known.
        'env(GATUS_URL)' => '',
        'home.gatus.url' => '%env(GATUS_URL)%',
        // Signing in, through an OpenID Connect provider. Without its address Lares has no sign-in.
        'env(OIDC_ISSUER)' => '',
        'env(OIDC_CLIENT_ID)' => '',
        'env(OIDC_CLIENT_SECRET)' => '',
        'core.sign_in.issuer' => '%env(OIDC_ISSUER)%',
        'core.sign_in.client_id' => '%env(OIDC_CLIENT_ID)%',
        'core.sign_in.client_secret' => '%env(OIDC_CLIENT_SECRET)%',
        // Notifications by Web Push: the pair of keys they are signed with (`lares:push:keys` makes one),
        // and whom a push service may turn to. Without all three no device is offered notifications.
        'env(PUSH_PUBLIC_KEY)' => '',
        'env(PUSH_PRIVATE_KEY)' => '',
        'env(PUSH_CONTACT)' => '',
        // The container that leads to Garmin. Without its address nothing about Garmin is shown or asked.
        'env(GARMIN_URL)' => '',
        'training.garmin.url' => '%env(GARMIN_URL)%',
        'core.push.public_key' => '%env(PUSH_PUBLIC_KEY)%',
        'core.push.private_key' => '%env(PUSH_PRIVATE_KEY)%',
        'core.push.contact' => '%env(PUSH_CONTACT)%',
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
            // The tests never ask a library or the monitoring, whatever the machine's settings say.
            'home.immich.url' => '',
            'home.immich.key' => '',
            'home.gatus.url' => '',
            // The tests sign in against a stand-in provider, which answers from memory.
            'core.sign_in.issuer' => 'https://sso.test',
            'core.sign_in.client_id' => 'lares-test',
            'core.sign_in.client_secret' => 'a-secret',
        ],
        'services' => [
            'Lares\\Tests\\Core\\SignIn\\StandInProvider' => [],
            // Notices go to a stand-in that keeps them, never to a push service.
            'Lares\\Core\\Notification\\Sender' => [
                'class' => 'Lares\\Tests\\Core\\Notification\\StandInSender',
            ],
            // Garmin is a stand-in that answers from memory.
            'Lares\\Training\\Garmin\\Service' => [
                'class' => 'Lares\\Tests\\Training\\Garmin\\StandInGarmin',
            ],
            // A screen nobody has opened, to try the rule "closed unless opened" on.
            'Lares\\Tests\\Core\\SignIn\\ClosedScreenController' => [
                'autowire' => true,
                'autoconfigure' => true,
            ],
            // A screen behind the programs' firewall, to try a token on.
            'Lares\\Tests\\Core\\SignIn\\ProgramScreenController' => [
                'autowire' => true,
                'autoconfigure' => true,
            ],
            // Two screens that fail, to see the error pages.
            'Lares\\Tests\\Core\\Error\\BrokenScreenController' => [
                'autowire' => true,
                'autoconfigure' => true,
            ],
        ],
    ],
]);
