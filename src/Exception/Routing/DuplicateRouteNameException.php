<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Routing;

use RuntimeException;

/**
 * Thrown when multiple route definitions share the same name.
 */
final class DuplicateRouteNameException extends RuntimeException
{
}
