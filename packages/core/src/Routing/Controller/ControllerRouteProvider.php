<?php

declare(strict_types=1);

namespace NomadRelay\Routing\Controller;

use ArgumentCountError;
use Error;
use NomadRelay\Attribute\Routing\DiscoverControllers;
use NomadRelay\Exception\Routing\InvalidControllerDiscoveryAttributeError;
use NomadRelay\Exception\Routing\InvalidControllerException;
use NomadRelay\Exception\Routing\InvalidRouteHandlerException;
use NomadRelay\Routing\AttributeRouteReader;
use NomadRelay\Routing\RouteDefinition;
use Psr\Container\ContainerExceptionInterface;
use ReflectionClass;
use ReflectionException;

/**
 * Provides attribute-based routes from module controllers.
 *
 * Controller discovery requires explicit activation through
 * the DiscoverControllers attribute on the module class.
 *
 * Discovery and dependency resolution are deferred until
 * the returned iterable is consumed.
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
     * Provides routes from controllers of an opted-in module.
     *
     * Modules without the DiscoverControllers attribute are
     * ignored without scanning directories or resolving services.
     *
     * @param class-string $moduleClass Fully qualified module class name.
     *
     * @return iterable<int, RouteDefinition>
     *
     * @throws ReflectionException If reflection fails.
     * @throws ContainerExceptionInterface If controller resolution fails.
     * @throws InvalidControllerException If a resolved controller is invalid.
     * @throws InvalidControllerDiscoveryAttributeError If the discovery
     *                                                  attribute is invalid.
     * @throws InvalidRouteHandlerException If a route handler is invalid.
     */
    public function routesFor(string $moduleClass): iterable
    {
        if (!$this->isDiscoveryEnabled($moduleClass)) {
            return;
        }

        $classes = $this->discovery->discover($moduleClass);

        $controllers = $this->resolver->resolve($classes);

        foreach ($controllers as $controller) {
            foreach (AttributeRouteReader::read($controller) as $route) {
                yield $route;
            }
        }
    }

    /**
     * Determines whether a module explicitly enables
     * automatic controller discovery.
     *
     * Validates the attribute declaration before allowing
     * filesystem discovery or dependency resolution.
     *
     * @param class-string $moduleClass Fully qualified module class name.
     *
     * @throws ReflectionException If the module cannot be reflected.
     * @throws InvalidControllerDiscoveryAttributeError If the attribute
     *                                                  declaration is invalid.
     */
    private function isDiscoveryEnabled(string $moduleClass): bool
    {
        $reflection = new ReflectionClass($moduleClass);

        $attributes = $reflection->getAttributes(
            DiscoverControllers::class,
        );

        if ($attributes === []) {
            return false;
        }

        try {
            if ($attributes[0]->getArguments() !== []) {
                throw new ArgumentCountError(
                    'DiscoverControllers does not accept arguments.',
                );
            }

            $attributes[0]->newInstance();
        } catch (Error $error) {
            throw new InvalidControllerDiscoveryAttributeError(
                message: sprintf(
                    'Invalid controller discovery attribute on module "%s".',
                    $moduleClass,
                ),
                previous: $error,
            );
        }

        return true;
    }
}
