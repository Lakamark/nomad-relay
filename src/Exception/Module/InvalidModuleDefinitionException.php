<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Module;

use InvalidArgumentException;

/**
 * Indicates that a module definition contains invalid arguments.
 *
 * This exception is thrown when a module identifier does not
 * conform to the expected format or when the declared module
 * class does not satisfy the module contract.
 */
final class InvalidModuleDefinitionException extends InvalidArgumentException
{
}
