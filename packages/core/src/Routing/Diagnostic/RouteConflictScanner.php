<?php

declare(strict_types=1);

namespace NomadRelay\Routing\Diagnostic;

use Generator;
use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Routing\RouteOrigin;
use NomadRelay\Routing\RouteRegistration;

/**
 * Scans route definitions and registrations for conflicts.
 *
 * Preserves registration origins when available and yields
 * conflicts lazily to support immediate validation and
 * complete diagnostic inspection.
 *
 * @internal
 */
final class RouteConflictScanner
{
    /**
     * Scans routes in registration order.
     *
     * When a conflict type is specified, only the corresponding
     * comparison rules and indexes are used.
     *
     * @param iterable<RouteDefinition|RouteRegistration> $definitions
     *     Route definitions or registrations to inspect.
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

        foreach ($definitions as $entry) {
            $definition = self::definitionOf($entry);

            if ($checkNames) {
                foreach ($routesByName[$definition->name] ?? [] as $registered) {
                    yield self::createConflict(
                        RouteConflictType::DuplicateName,
                        $registered,
                        $entry,
                    );
                }

                $routesByName[$definition->name][] = $entry;
            }

            if (!$checkMethods) {
                continue;
            }

            $canonicalPath = RouteConflictRules::canonicalizePath(
                $definition->path,
            );

            foreach ($routesByPath[$canonicalPath] ?? [] as $registered) {
                $previous = self::definitionOf($registered);

                if (
                    !RouteConflictRules::methodsOverlap(
                        $previous->methods,
                        $definition->methods,
                    )
                ) {
                    continue;
                }

                yield self::createConflict(
                    RouteConflictType::MethodOverlap,
                    $registered,
                    $entry,
                );
            }

            $routesByPath[$canonicalPath][] = $entry;
        }
    }

    /**
     * Returns the original route definition associated
     * with a registration or standalone definition.
     */
    private static function definitionOf(
        RouteDefinition|RouteRegistration $entry,
    ): RouteDefinition {
        return $entry instanceof RouteRegistration
            ? $entry->definition
            : $entry;
    }

    /**
     * Returns registration origin metadata when available.
     *
     * Standalone route definitions have no registration origin.
     */
    private static function originOf(
        RouteDefinition|RouteRegistration $entry,
    ): ?RouteOrigin {
        return $entry instanceof RouteRegistration
            ? $entry->origin
            : null;
    }

    /**
     * Creates a conflict while preserving the original
     * definitions and their independent registration origins.
     */
    private static function createConflict(
        RouteConflictType $type,
        RouteDefinition|RouteRegistration $first,
        RouteDefinition|RouteRegistration $second,
    ): RouteConflict {
        return new RouteConflict(
            type: $type,
            first: self::definitionOf($first),
            second: self::definitionOf($second),
            firstOrigin: self::originOf($first),
            secondOrigin: self::originOf($second),
        );
    }
}
