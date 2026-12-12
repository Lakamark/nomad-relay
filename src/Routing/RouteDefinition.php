<?php

declare(strict_types=1);

namespace NomadRelay\Routing;

use Closure;

/**
 * Represents an immutable HTTP route definition.
 *
 * Describes a route and its associated handler independently
 * of the underlying routing engine.
 */
final readonly class RouteDefinition
{
    /**
     * Creates an HTTP route definition.
     *
     * @param string $name Unique identifier for the route.
     * @param string $path URL path pattern matched by the route.
     * @param list<string> $methods HTTP methods accepted by the route.
     * @param Closure $handler Callback invoked when the route matches.
     */
    public function __construct(
        public string $name,
        public string $path,
        public array $methods,
        public Closure $handler,
    ) {
    }
}
