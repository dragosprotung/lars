<?php

declare(strict_types=1);

use Pentatrion\ViteBundle\Controller\ProfilerController;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    // The Vite panel of the debug toolbar links to this route, and the toolbar fails to render without it.
    $routes->add('_profiler_vite', '/_profiler/vite')->controller([ProfilerController::class, 'info']);
};
