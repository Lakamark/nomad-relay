<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Module;

use RuntimeException;

/**
 * Indicates that a module failed during application startup.
 *
 * Provides context about the failing module while preserving
 * the original cause for error reporting and diagnostics.
 */
final class ModuleLoadException extends RuntimeException
{
}
