<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Http;

use InvalidArgumentException;

/**
 * Indicates that a middleware definition violates
 * the required definition contract.
 */
final class InvalidMiddlewareDefinitionException extends InvalidArgumentException
{
}
