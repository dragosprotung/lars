<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container
        ->services()
        ->defaults()
        ->autowire()
        ->autoconfigure()
        ->load('Lares\\', resource: '../src/')
        ->exclude([
            '../src/Kernel.php',
            // Models and read models are values, made with `new`, never services.
            '../src/*/Model/',
            '../src/*/Projection/*/*',
        ]);
};
