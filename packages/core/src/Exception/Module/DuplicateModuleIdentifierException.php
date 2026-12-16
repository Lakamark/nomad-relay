<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Module;

use RuntimeException;

/**
 * Indicates that a module identifier is already registered.
 *
 * Prevents an existing module definition from being silently
 * replaced by another definition with the same identifier.
 */
final class DuplicateModuleIdentifierException extends RuntimeException
{
}
