<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Module;

use RuntimeException;

/**
 * Indicates an attempt to remove a built-in module from the registry.
 *
 * Built-in modules may be disabled, but their definitions
 * must remain registered.
 */
final class BuiltInModuleRemovalException extends RuntimeException
{
}
