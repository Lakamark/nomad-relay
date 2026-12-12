<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Routing;

use InvalidArgumentException;

/**
 * Thrown when an annotated route handler is invalid.
 */
final class InvalidRouteHandlerException extends InvalidArgumentException
{
}
