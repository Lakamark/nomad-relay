<?php

declare(strict_types=1);

namespace NomadRelay\Routing\Diagnostic;

use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Routing\RouteRegistration;

/**
 * Detects conflicts between route definitions.
 *
 * Collects every conflict without interrupting inspection.
 */
final class RouteConflictDetector
{
    /**
     * Inspects route definitions and registrations in registration order.
     *
     * Preserves original route definitions and their origin metadata
     * when available.
     *
     * @param iterable<RouteDefinition|RouteRegistration> $definitions
     *     Route definitions or registrations to inspect.
     *
     * @return list<RouteConflict>
     */
    public function detect(iterable $definitions): array
    {
        return iterator_to_array(
            RouteConflictScanner::scan($definitions),
            false,
        );
    }
}
