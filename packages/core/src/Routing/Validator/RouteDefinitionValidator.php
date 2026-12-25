<?php

declare(strict_types=1);

namespace NomadRelay\Routing\Validator;

use NomadRelay\Exception\Routing\ConflictingRouteException;
use NomadRelay\Exception\Routing\DuplicateRouteNameException;
use NomadRelay\Routing\Diagnostic\RouteConflictScanner;
use NomadRelay\Routing\Diagnostic\RouteConflictType;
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
        $conflicts = RouteConflictScanner::scan(
            $definitions,
            RouteConflictType::DuplicateName,
        );

        foreach ($conflicts as $conflict) {
            throw new DuplicateRouteNameException(sprintf(
                'Route name "%s" is already registered.',
                $conflict->second->name,
            ));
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
        $conflicts = RouteConflictScanner::scan(
            $definitions,
            RouteConflictType::MethodOverlap,
        );

        foreach ($conflicts as $conflict) {
            throw new ConflictingRouteException(sprintf(
                'Routes "%s" and "%s" accept a common HTTP method on "%s".',
                $conflict->first->name,
                $conflict->second->name,
                $conflict->second->path,
            ));
        }
    }
}
