<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Console;

use InvalidArgumentException;

/**
 * Thrown when a console command name is already registered.
 */
final class DuplicateCommandNameException extends InvalidArgumentException
{
}
