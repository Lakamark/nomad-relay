<?php

declare(strict_types=1);

namespace NomadRelay\Contracts\Routing;

use NomadRelay\Routing\RouteDefinition;

/**
 * Defines the contract for modules that expose HTTP routes.
 *
 * Implementing this interface allows a module to contribute
 * route definitions to the application's routing system.
 */
interface RoutesProviderInterface
{
    /**
     * Returns the HTTP route definitions provided by the module.
     *
     * Implementations may return an array or any other iterable
     * containing route definitions.
     *
     * @return iterable<RouteDefinition>
     */
    public function routes(): iterable;
}
