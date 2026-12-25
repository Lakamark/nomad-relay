<?php

declare(strict_types=1);

namespace NomadRelay\Routing\Diagnostic;

/**
 * Identifies the type of conflict between two route definitions.
 */
enum RouteConflictType: string
{
    case DuplicateName = 'route.duplicate_name';
    case MethodOverlap = 'route.method_overlap';
}
