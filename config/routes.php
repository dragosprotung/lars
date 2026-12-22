<?php

declare(strict_types=1);

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    // Every service with a #[Route], whatever its module: a new module needs no line here.
    $routes->import('routing.controllers');

    $routes->import('@LiveComponentBundle/config/routes.php')->prefix('/_components');

    // What programs ask: the address of each MCP server, as `config/packages/mcp.php` names it.
    $routes->import('.', 'mcp');
};
