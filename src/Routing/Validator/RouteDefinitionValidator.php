<?php

declare(strict_types=1);

namespace NomadRelay\Routing\Validator;

use NomadRelay\Exception\Routing\ConflictingRouteException;
use NomadRelay\Exception\Routing\DuplicateRouteNameException;
use NomadRelay\Routing\RouteDefinition;

/**
 * Validates route definitions before they reach the routing engine.
 *
 * @internal
 */
final class RouteDefinitionValidator
{
    /**
     * Ensures that each route has a unique name.
     *
     * @param iterable<RouteDefinition> $definitions Routes to validate.
     *
     * @throws DuplicateRouteNameException If multiple definitions
     *         share the same route name.
     */
    public static function validateUniqueNames(iterable $definitions): void
    {
        $names = [];

        foreach ($definitions as $definition) {
            if (isset($names[$definition->name])) {
                throw new DuplicateRouteNameException(sprintf(
                    'Route name "%s" is already registered.',
                    $definition->name,
                ));
            }

            $names[$definition->name] = true;
        }
    }

    /**
     * Ensures that equivalent route paths do not accept
     * overlapping HTTP methods.
     *
     * @param iterable<RouteDefinition> $definitions Routes to validate.
     *
     * @throws ConflictingRouteException If multiple routes accept
     *         a common HTTP method on equivalent paths.
     */
    public static function validateMethodConflicts(iterable $definitions): void
    {
        $routesByPath = [];

        foreach ($definitions as $definition) {
            $canonicalPath = self::canonicalizePath($definition->path);

            foreach ($routesByPath[$canonicalPath] ?? [] as $registered) {
                if (self::methodsOverlap($registered->methods, $definition->methods)) {
                    throw new ConflictingRouteException(sprintf(
                        'Routes "%s" and "%s" accept a common HTTP method on "%s".',
                        $registered->name,
                        $definition->name,
                        $definition->path,
                    ));
                }
            }

            $routesByPath[$canonicalPath][] = $definition;
        }
    }

    /**
     * Determines whether two route method lists overlap.
     *
     * An empty method list accepts any HTTP method.
     * GET routes also implicitly accept HEAD requests.
     *
     * @param list<string> $first
     * @param list<string> $second
     */
    private static function methodsOverlap(array $first, array $second): bool
    {
        if ($first === [] || $second === []) {
            return true;
        }

        if (in_array('GET', $first, true)) {
            $first[] = 'HEAD';
        }

        if (in_array('GET', $second, true)) {
            $second[] = 'HEAD';
        }

        return array_intersect($first, $second) !== [];
    }

    /**
     * Returns a canonical path for route conflict detection.
     *
     * Parameter names are ignored when comparing simple
     * dynamic route paths.
     */
    private static function canonicalizePath(string $path): string
    {
        return preg_replace(
            '/\{[a-zA-Z_][a-zA-Z0-9_]*}/',
            '{}',
            $path,
        ) ?? $path;
    }
}
