<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Configuration;

use RuntimeException;
use SensitiveParameter;

/**
 * Indicates that an application environment file cannot
 * be read, exceeds the size limit or contains invalid syntax.
 *
 * Exception messages identify the affected file without
 * exposing its contents or absolute filesystem path.
 *
 * Filesystem path arguments are marked as sensitive to prevent
 * accidental disclosure through exception stack traces.
 */
final class InvalidEnvironmentFileException extends RuntimeException
{
    /**
     * Report the configured byte limit without exposing the directory or contents.
     */
    public static function tooLarge(
        #[SensitiveParameter]
        string $path,
        int $maximumBytes,
    ): self {
        return new self(
            sprintf(
                'Environment file "%s" exceeds the maximum size of %d bytes.',
                basename($path),
                $maximumBytes
            )
        );
    }

    /**
     * Create an exception for an environment file containing
     * invalid dotenv syntax.
     *
     * @param string $path Path to the affected environment file.
     */
    public static function invalidSyntax(
        #[SensitiveParameter]
        string $path,
    ): self {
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
    public static function unreadableFile(
        #[SensitiveParameter]
        string $path,
    ): self {
        return new self(
            sprintf(
                'Unable to read environment file "%s".',
                basename($path)
            )
        );
    }

    /**
     * Report invalid reference order without exposing the file contents or directory.
     */
    public static function invalidReferenceOrder(
        #[SensitiveParameter]
        string $path,
    ): self {
        return new self(sprintf('Invalid reference order in environment file "%s".', basename($path)));
    }

    /**
     * Report expansion limit exceeded without exposing the file contents or directory.
     */
    public static function expansionLimit(
        #[SensitiveParameter]
        string $path,
    ): self {
        return new self(sprintf('Expansion limit exceeded in environment file "%s".', basename($path)));
    }

    /**
     * Report a null byte without disclosing the original input.
     */
    public static function nullByte(
        #[SensitiveParameter]
        string $path,
    ): self {
        return new self(sprintf('Environment file "%s" contains a null byte.', basename($path)));
    }

    /**
     * Report an invalid UTF-8 sequence before parsing changes its bytes.
     */
    public static function invalidUtf8(
        #[SensitiveParameter]
        string $path,
    ): self {
        return new self(sprintf('Environment file "%s" contains invalid UTF-8.', basename($path)));
    }
}
