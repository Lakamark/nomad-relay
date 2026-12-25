<?php

declare(strict_types=1);

namespace NomadRelay\Routing\Controller;

use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Contracts\Routing\RoutesProviderInterface;
use NomadRelay\Routing\RouteDefinition;

/**
 * Collects controller routes from enabled application modules.
 *
 * Controller discovery is deferred until the first route
 * collection request. Successfully collected routes are
 * retained for the lifetime of this collection.
 */
final class ControllerRouteCollection implements RoutesProviderInterface
{
    /**
     * @var list<RouteDefinition>|null
     */
    private ?array $routes = null;

    /**
     * @param list<ModuleInterface> $modules Enabled modules in boot order.
     */
    public function __construct(
        private readonly array $modules,
        private readonly ControllerRouteProvider $provider,
    ) {
    }

    /**
     * Returns controller routes in module discovery order.
     *
     * @return list<RouteDefinition>
     */
    public function routes(): array
    {
        if ($this->routes !== null) {
            return $this->routes;
        }

        $routes = [];

        foreach ($this->modules as $module) {
            foreach ($this->provider->routesFor($module::class) as $route) {
                $routes[] = $route;
            }
        }

        return $this->routes = $routes;
    }
}
