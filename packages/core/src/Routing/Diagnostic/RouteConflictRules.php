<?php

declare(strict_types=1);

namespace NomadRelay\Routing\Diagnostic;

/**
 * Provides shared route conflict comparison rules.
 *
 * Used by runtime validation and diagnostic inspection
 * to ensure consistent routing behavior.
 *
 * @internal
 */
final class RouteConflictRules
{
    /**
     * Determines whether two HTTP method lists overlap.
     *
     * An empty method list accepts any HTTP method.
     * GET routes also implicitly accept HEAD requests.
     *
     * @param list<string> $first
     * @param list<string> $second
     */
    public static function methodsOverlap(
        array $first,
        array $second,
    ): bool {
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
    public static function canonicalizePath(string $path): string
    {
        return preg_replace(
            '/\{[a-zA-Z_][a-zA-Z0-9_]*}/',
            '{}',
            $path,
        ) ?? $path;
    }
}
