<?php

declare(strict_types=1);

namespace NomadRelay\Routing;

/**
 * Associates a route definition with its registration origin.
 *
 * Multiple registrations may reference the same route definition
 * while preserving independent origin metadata.
 *
 * Custom route providers can expose registrations through
 * RouteRegistrationsProviderInterface to support diagnostic
 * inspection without modifying existing route definitions.
 */
final readonly class RouteRegistration
{
    /**
     * Creates an immutable route registration.
     *
     * @param RouteDefinition $definition Original route definition.
     * @param RouteOrigin $origin Registration origin metadata.
     */
    public function __construct(
        public RouteDefinition $definition,
        public RouteOrigin $origin,
    ) {
    }
}
