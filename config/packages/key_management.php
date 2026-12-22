<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\App;

return App::config([
    'key_management' => [
        // The one key for whatever the database holds encrypted (`Core\Infrastructure\Doctrine\EncryptedText`).
        // It is apart from APP_SECRET, which can be changed at any time.
        'clients' => [
            'database' => 'sodium://?keys[database]=%env(urlencode:DATABASE_KEY)%',
        ],
    ],
]);
