<?php

declare(strict_types=1);

namespace NomadRelay\Exception\DateTime;

use InvalidArgumentException;

/**
 * Indicates that a date or time value cannot be parsed
 * according to the expected format and validation rules.
 *
 * Extending InvalidArgumentException preserves compatibility
 * with generic argument validation while allowing consumers
 * to handle date and time parsing failures specifically.
 */
final class InvalidDateTimeException extends InvalidArgumentException
{
}
