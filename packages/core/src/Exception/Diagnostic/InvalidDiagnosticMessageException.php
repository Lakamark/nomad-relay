<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Diagnostic;

use InvalidArgumentException;

/**
 * Thrown when a diagnostic message contains no meaningful content.
 */
final class InvalidDiagnosticMessageException extends InvalidArgumentException
{
}
