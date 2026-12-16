<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Routing;

use RuntimeException;

/**
 * Thrown when multiple routes accept a common HTTP method
 * on the same path.
 */
final class ConflictingRouteException extends RuntimeException
{
}
