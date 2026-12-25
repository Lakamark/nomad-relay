<?php

declare(strict_types=1);

namespace NomadRelay\Routing\Diagnostic;

use NomadRelay\Routing\RouteDefinition;

/**
 * Detects conflicts between route definitions.
 *
 * Collects every conflict without interrupting inspection.
 */
final class RouteConflictDetector
{
    /**
     * Inspects route definitions in registration order.
     *
     * Preserves both original route definitions
     * for each detected conflict.
     *
     * @param iterable<RouteDefinition> $definitions Routes to inspect.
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
