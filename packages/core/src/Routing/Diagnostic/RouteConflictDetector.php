<?php

declare(strict_types=1);

namespace NomadRelay\Routing\Diagnostic;

use NomadRelay\Routing\RouteDefinition;

/**
 * Detects conflicts between route definitions.
 *
 * Collects conflicts without interrupting the inspection
 * when an invalid route combination is encountered.
 */
final class RouteConflictDetector
{
    /**
     * Inspects route definitions in registration order.
     *
     * Reports every conflicting pair while preserving
     * the original route definitions.
     *
     * @param iterable<RouteDefinition> $definitions Routes to inspect.
     *
     * @return list<RouteConflict>
     */
    public function detect(iterable $definitions): array
    {
        $conflicts = [];
        $routesByName = [];
        $routesByPath = [];

        foreach ($definitions as $definition) {
            foreach ($routesByName[$definition->name] ?? [] as $registered) {
                $conflicts[] = new RouteConflict(
                    type: RouteConflictType::DuplicateName,
                    first: $registered,
                    second: $definition,
                );
            }

            $routesByName[$definition->name][] = $definition;

            $canonicalPath = RouteConflictRules::canonicalizePath(
                $definition->path,
            );

            foreach ($routesByPath[$canonicalPath] ?? [] as $registered) {
                if (
                    !RouteConflictRules::methodsOverlap(
                        $registered->methods,
                        $definition->methods,
                    )
                ) {
                    continue;
                }

                $conflicts[] = new RouteConflict(
                    type: RouteConflictType::MethodOverlap,
                    first: $registered,
                    second: $definition,
                );
            }

            $routesByPath[$canonicalPath][] = $definition;
        }

        return $conflicts;
    }
}
