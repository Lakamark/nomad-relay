<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Module;

use InvalidArgumentException;

/**
 * Indicates that a supplied module instance does not
 * satisfy the module contract.
 *
 * Prevents incompatible entries from being accepted
 * by the module loading system.
 */
final class InvalidModuleException extends InvalidArgumentException
{
}
