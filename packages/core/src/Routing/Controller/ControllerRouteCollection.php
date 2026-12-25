<?php

declare(strict_types=1);

namespace NomadRelay\Routing\Controller;

use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Contracts\Routing\RouteRegistrationsProviderInterface;
use NomadRelay\Exception\Routing\InvalidRouteHandlerException;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Routing\RouteOrigin;
use NomadRelay\Routing\RouteRegistration;
use ReflectionFunction;

/**
 * Associates a route definition with its registration origin.
 *
 * Multiple registrations may reference the same route definition
 * while preserving independent origin metadata.
 *
 * Route providers can expose these registrations to support
 * diagnostic inspection without modifying route definitions.
 */
final class ControllerRouteCollection implements RouteRegistrationsProviderInterface
{
    /**
     * @var list<RouteDefinition>|null
     */
    private ?array $routes = null;

    /**
     * Stores the owning module class for each cached route.
     *
     * @var list<class-string<ModuleInterface>>
     */
    private array $moduleClasses = [];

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
     * Preserves the owning module class for diagnostic inspection.
     *
     * @return list<RouteDefinition>
     */
    public function routes(): array
    {
        if ($this->routes !== null) {
            return $this->routes;
        }

        $routes = [];
        $moduleClasses = [];

        foreach ($this->modules as $module) {
            foreach ($this->provider->routesFor($module::class) as $route) {
                $routes[] = $route;
                $moduleClasses[] = $module::class;
            }
        }

        $this->moduleClasses = $moduleClasses;

        return $this->routes = $routes;
    }

    /**
     * Returns discovered controller routes with their registration
     * origins for diagnostic inspection.
     *
     * Reuses cached route definitions without repeating controller
     * discovery or dependency resolution.
     *
     * @return iterable<int, RouteRegistration>
     *
     *  @throws InvalidRouteHandlerException If a discovered controller
     *          handler has invalid registration metadata.
     *
     */
    public function registrations(): iterable
    {
        foreach ($this->routes() as $index => $route) {
            $reflection = new ReflectionFunction($route->handler);

            $controller = $reflection->getClosureThis();

            if ($controller === null) {
                throw new InvalidRouteHandlerException(
                    'A discovered controller handler must be bound to an instance.',
                );
            }


            $method = $reflection->getName();

            yield new RouteRegistration(
                definition: $route,
                origin: RouteOrigin::controller(
                    moduleClass: $this->moduleClasses[$index],
                    controllerClass: $controller::class,
                    method: $method,
                ),
            );
        }
    }
}
