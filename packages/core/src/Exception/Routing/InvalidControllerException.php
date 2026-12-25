<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Routing;

use RuntimeException;

/**
 * Indicates that a service resolved from the container
 * does not match the requested controller class.
 */
final class InvalidControllerException extends RuntimeException
{
}
