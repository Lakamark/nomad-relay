<?php

declare(strict_types=1);

namespace NomadRelay\Routing\Diagnostic;

use NomadRelay\Routing\RouteDefinition;

/**
 * Describes a conflict between two route definitions.
 *
 * Preserves both original definitions for diagnostic tools
 * and application-level inspection.
 */
final readonly class RouteConflict
{
    /**
     * @param RouteConflictType $type Detected conflict category.
     * @param RouteDefinition $first Previously registered route.
     * @param RouteDefinition $second Conflicting route.
     */
    public function __construct(
        public RouteConflictType $type,
        public RouteDefinition $first,
        public RouteDefinition $second,
    ) {
    }
}
