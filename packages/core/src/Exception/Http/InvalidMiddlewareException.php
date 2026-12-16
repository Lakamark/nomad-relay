<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Http;

use InvalidArgumentException;

/**
 * Indicates that an invalid middleware was provided during
 * HTTP pipeline construction.
 */
final class InvalidMiddlewareException extends InvalidArgumentException
{
}
