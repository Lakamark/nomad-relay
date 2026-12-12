<?php

declare(strict_types=1);

namespace NomadRelay\Modules;

use NomadRelay\Contracts\Module\ModuleInterface;
use NomadRelay\Contracts\Routing\RoutesProviderInterface;
use NomadRelay\Exception\Routing\InvalidRouteHandlerException;
use NomadRelay\Routing\AttributeRouteReader;
use NomadRelay\Routing\RouteDefinition;
use ReflectionException;

/**
 * Provides a common foundation for HTTP-enabled modules.
 *
 * HTTP modules participate in the module lifecycle
 * and expose route definitions discovered through method attributes.
 */
abstract class AbstractHttpModule implements
    ModuleInterface,
    RoutesProviderInterface
{
    /**
     * Initializes the module.
     *
     * The default implementation performs no initialization.
     * Subclasses may override this method to perform
     * module-specific initialization.
     */
    public function load(): void
    {
    }

    /**
     * Discovers HTTP routes declared through method attributes.
     *
     * Route handlers are bound to the current module instance.
     * Discovery and validation occur when the returned
     * iterable is consumed.
     *
     * @return iterable<RouteDefinition>
     *
     * @throws ReflectionException
     * @throws InvalidRouteHandlerException
     */
    public function routes(): iterable
    {
        return AttributeRouteReader::read($this);
    }
}
