<?php

declare(strict_types=1);

namespace NomadRelay\Routing\Adapter\Symfony;

use NomadRelay\Routing\RouteDefinition;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

/**
 * Converts NomadRelay route definitions into Symfony routes.
 *
 * Preserves route names, paths, HTTP methods, handlers
 * and their original registration order.
 *
 * @internal
 */
final class RouteCollectionAdapter
{
    /**
     * Creates a Symfony route collection from validated definitions.
     *
     * @param iterable<RouteDefinition> $definitions Routes in matching order.
     * @return RouteCollection The adapted Symfony route collection.
     */
    public function create(iterable $definitions): RouteCollection
    {
        $routes = new RouteCollection();

        foreach ($definitions as $definition) {
            $routes->add(
                $definition->name,
                new Route(
                    path: $definition->path,
                    defaults: [
                        '_controller' => $definition->handler,
                    ],
                    methods: $definition->methods,
                ),
            );
        }

        return $routes;
    }
}
