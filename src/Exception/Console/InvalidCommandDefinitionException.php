<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Console;

use InvalidArgumentException;

/**
 * Thrown when a console command definition is invalid.
 */
final class InvalidCommandDefinitionException extends InvalidArgumentException
{
}
