<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Http;

use RuntimeException;

/**
 * Indicates an invalid middleware delegation attempt.
 */
final class MiddlewareDelegationException extends RuntimeException
{
}
