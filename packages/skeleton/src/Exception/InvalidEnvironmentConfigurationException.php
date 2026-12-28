<?php

declare(strict_types=1);

namespace App\Exception;

use UnexpectedValueException;

/**
 * Thrown when an environment configuration file returns
 * a value that does not satisfy the expected contract.
 */
final class InvalidEnvironmentConfigurationException extends UnexpectedValueException
{
}
