<?php

declare(strict_types=1);

namespace NomadRelay\Toolkit\Exception\Diagnostic;

use InvalidArgumentException;

/**
 * Thrown when a diagnostic result collection is not
 * a zero-based sequential list.
 */
final class InvalidDiagnosticResultCollectionException extends InvalidArgumentException
{
}
