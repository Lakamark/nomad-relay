<?php

declare(strict_types=1);

namespace NomadRelay\Routing\Diagnostic;

use NomadRelay\Routing\RouteDefinition;
use NomadRelay\Routing\RouteOrigin;

/**
 * Describes a conflict between two route definitions.
 *
 * Preserves the original definitions and their registration
 * origins when available for diagnostic inspection.
 */
final readonly class RouteConflict
{
    /**
     * Creates an immutable route conflict.
     *
     * Origin metadata remains optional to support inspection
     * of standalone route definitions.
     *
     * @param RouteConflictType $type Detected conflict category.
     * @param RouteDefinition $first Previously registered route.
     * @param RouteDefinition $second Conflicting route.
     * @param RouteOrigin|null $firstOrigin First registration origin.
     * @param RouteOrigin|null $secondOrigin Second registration origin.
     */
    public function __construct(
        public RouteConflictType $type,
        public RouteDefinition $first,
        public RouteDefinition $second,
        public ?RouteOrigin $firstOrigin = null,
        public ?RouteOrigin $secondOrigin = null,
    ) {
    }
}
