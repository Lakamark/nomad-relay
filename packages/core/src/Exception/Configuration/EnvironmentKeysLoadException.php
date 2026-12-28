<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Configuration;

use RuntimeException;

/**
 * Thrown when environment key declarations cannot be loaded
 * from a PHP configuration file.
 *
 * Exception messages must not expose configuration values
 * or sensitive application data.
 */
final class EnvironmentKeysLoadException extends RuntimeException
{
    /**
     * Create an exception for a configuration file returning
     * a value that does not satisfy the EnvironmentKeys contract.
     */
    public static function invalidReturnType(): self
    {
        return new self(
            'Environment configuration must return an EnvironmentKeys instance.'
        );
    }
}
