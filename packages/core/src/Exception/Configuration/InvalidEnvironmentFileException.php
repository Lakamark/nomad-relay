<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Configuration;

use RuntimeException;

/**
 * Indicates that an application environment file cannot
 * be loaded or contains invalid syntax.
 *
 * Exception messages identify the affected file without
 * exposing its contents or absolute filesystem path.
 */
final class InvalidEnvironmentFileException extends RuntimeException
{
    /**
     * Create an exception for an environment file containing
     * invalid dotenv syntax.
     *
     * @param string $path Path to the affected environment file.
     */
    public static function invalidSyntax(string $path): self
    {
        return new self(
            sprintf(
                'Invalid syntax in environment file "%s".',
                basename($path)
            )
        );
    }

    /**
     * Create an exception for an environment file that exists
     * but cannot be read.
     *
     * @param string $path Path to the affected environment file.
     */
    public static function unreadableFile(string $path): self
    {
        return new self(
            sprintf(
                'Unable to read environment file "%s".',
                basename($path)
            )
        );
    }
}
