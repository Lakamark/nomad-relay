<?php

declare(strict_types=1);

namespace NomadRelay\Routing\Diagnostic;

use Generator;
use NomadRelay\Routing\RouteDefinition;

/**
 * Scans route definitions for registration conflicts.
 *
 * Conflicts are yielded lazily so consumers can stop
 * at the first conflict or inspect the complete collection.
 *
 * @internal
 */
final class RouteConflictScanner
{
    /**
     * Scans route definitions in registration order.
     *
     * When a conflict type is specified, only the corresponding
     * comparison rules and indexes are used.
     *
     * @param iterable<RouteDefinition> $definitions Routes to inspect.
     * @param RouteConflictType|null $only Optional conflict type filter.
     *
     * @return Generator<int, RouteConflict>
     */
    public static function scan(
        iterable $definitions,
        ?RouteConflictType $only = null,
    ): Generator {
        $routesByName = [];
        $routesByPath = [];

        $checkNames = $only === null
            || $only === RouteConflictType::DuplicateName;

        $checkMethods = $only === null
            || $only === RouteConflictType::MethodOverlap;

        foreach ($definitions as $definition) {
            if ($checkNames) {
                foreach ($routesByName[$definition->name] ?? [] as $registered) {
                    yield new RouteConflict(
                        type: RouteConflictType::DuplicateName,
                        first: $registered,
                        second: $definition,
                    );
                }

                $routesByName[$definition->name][] = $definition;
            }

            if (!$checkMethods) {
                continue;
            }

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

                yield new RouteConflict(
                    type: RouteConflictType::MethodOverlap,
                    first: $registered,
                    second: $definition,
                );
            }

            $routesByPath[$canonicalPath][] = $definition;
        }
    }
}
