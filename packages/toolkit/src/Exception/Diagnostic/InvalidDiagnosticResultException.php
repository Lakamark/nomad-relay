<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Exception\Diagnostic;

use InvalidArgumentException;

/**
 * Thrown when a diagnostic report contains an invalid result.
 */
final class InvalidDiagnosticResultException extends InvalidArgumentException
{
}
