<?php

declare(strict_types=1);

namespace NomadRelay\Routing\Controller;

use NomadRelay\Exception\Routing\InvalidControllerException;
use NomadRelay\Exception\Routing\InvalidRouteHandlerException;
use NomadRelay\Routing\AttributeRouteReader;
use NomadRelay\Routing\RouteDefinition;
use Psr\Container\ContainerExceptionInterface;
use ReflectionException;

/**
 * Provides attribute-based routes from module controllers.
 *
 * Coordinates controller discovery, dependency resolution
 * and route extraction while preserving discovery order.
 */
final readonly class ControllerRouteProvider
{
    /**
     * Creates a controller route provider using the supplied
     * discovery and resolution services.
     */
    public function __construct(
        private ControllerDiscovery $discovery,
        private ControllerResolver $resolver,
    ) {
    }

    /**
     * Provides routes declared by the controllers of a module.
     *
     * Discovery and resolution begin when the returned
     * iterable is consumed.
     *
     * @param class-string $moduleClass Fully qualified module class name.
     *
     * @return iterable<int, RouteDefinition>
     *
     * @throws ReflectionException If reflection fails.
     * @throws ContainerExceptionInterface If controller resolution fails.
     * @throws InvalidControllerException If a resolved controller is invalid.
     * @throws InvalidRouteHandlerException If a route handler is invalid.
     */
    public function routesFor(string $moduleClass): iterable
    {
        $classes = $this->discovery->discover($moduleClass);

        $controllers = $this->resolver->resolve($classes);

        foreach ($controllers as $controller) {
            foreach (AttributeRouteReader::read($controller) as $route) {
                yield $route;
            }
        }
    }
}
