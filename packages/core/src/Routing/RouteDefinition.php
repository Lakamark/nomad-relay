<?php

declare(strict_types=1);

namespace NomadRelay\Routing;

use Closure;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Describes a route and its handler independently of the routing engine.
 */
final readonly class RouteDefinition
{
    /**
     * HTTP methods normalized to uppercase.
     *
     * An empty list accepts any HTTP method.
     *
     * @var list<string>
     */
    public array $methods;

    /**
     * @param string $name Unique route name.
     * @param string $path URL path matched by the route.
     * @param list<string> $methods HTTP methods accepted by the route.
     * @param Closure(Request): Response $handler The HTTP route handler.
     */
    public function __construct(
        public string $name,
        public string $path,
        array $methods,
        public Closure $handler,
    ) {
        $this->methods = array_map('strtoupper', $methods);
    }
}
