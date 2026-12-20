<?php

declare(strict_types=1);

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    // To look at an error page as production draws it: /_error/404, /_error/403, /_error/500.
    $routes->import('@FrameworkBundle/Resources/config/routing/errors.php')->prefix('/_error');
};
