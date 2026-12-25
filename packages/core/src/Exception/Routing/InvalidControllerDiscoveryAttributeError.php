<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Routing;

use Error;

/**
 * Indicates an invalid controller discovery attribute declaration.
 *
 * Preserves the original PHP error as the previous throwable.
 */
final class InvalidControllerDiscoveryAttributeError extends Error
{
}
