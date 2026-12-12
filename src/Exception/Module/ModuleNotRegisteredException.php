<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Module;

use RuntimeException;

/**
 * Indicates that an operation requires a registered module.
 *
 * Prevents activation of modules whose definitions
 * are missing from the registry.
 */
final class ModuleNotRegisteredException extends RuntimeException
{
}
