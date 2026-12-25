<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Diagnostic;

use InvalidArgumentException;

/**
 * Thrown when a diagnostic code does not satisfy
 * the required identifier format.
 */
final class InvalidDiagnosticCodeException extends InvalidArgumentException
{
}
