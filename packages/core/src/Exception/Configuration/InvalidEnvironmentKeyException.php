<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Configuration;

use InvalidArgumentException;

/**
 * Indicates an invalid environment variable registration.
 *
 * Exception messages identify the registration category and
 * position without exposing the supplied variable contents.
 */
final class InvalidEnvironmentKeyException extends InvalidArgumentException
{
    /**
     * Create an exception for an invalid environment variable
     * collection structure.
     *
     * @param 'required'|'optional' $category Registration category.
     */
    public static function invalidList(string $category): self
    {
        return new self(
            sprintf(
                '%s environment variable names must be provided as a list.',
                ucfirst($category)
            )
        );
    }

    /**
     * Create an exception for a non-string environment
     * variable declaration.
     *
     * @param 'required'|'optional' $category Registration category.
     * @param int $index Zero-based registration position.
     */
    public static function invalidType(
        string $category,
        int $index,
    ): self {
        return new self(
            sprintf(
                'Invalid %s environment variable at index %d. Expected a string.',
                $category,
                $index
            )
        );
    }

    /**
     * Create an exception for an invalid environment variable name.
     *
     * @param 'required'|'optional' $category Registration category.
     * @param int $index Zero-based registration position.
     */
    public static function invalidName(
        string $category,
        int $index,
    ): self {
        return new self(
            sprintf(
                'Invalid %s environment variable name at index %d. '
                . 'Expected an uppercase letter followed by uppercase letters, digits or underscores.',
                $category,
                $index
            )
        );
    }

    /**
     * Create an exception when an application attempts to
     * reclassify a built-in environment variable.
     *
     * @param string $name Validated built-in variable name.
     * @param 'required'|'optional' $category Registration category.
     */
    public static function builtInKeyRegistration(
        string $name,
        string $category,
    ): self {
        return new self(
            sprintf(
                'Built-in environment variable "%s" cannot be registered as %s.',
                $name,
                $category
            )
        );
    }

    /**
     * Create an exception when a variable is registered
     * as both required and optional.
     *
     * @param string $name Validated environment variable name.
     */
    public static function conflictingRegistration(string $name): self
    {
        return new self(
            sprintf(
                'Environment variable "%s" cannot be both required and optional.',
                $name
            )
        );
    }

    /**
     * Create an exception for an unregistered environment variable
     * declared in a runtime environment file.
     *
     * Only the variable name and filename are included.
     * The variable value is never included in the exception message.
     *
     * @param string $name Unknown environment variable name.
     * @param string $filename Environment filename without its directory.
     */
    public static function unknownVariable(
        string $name,
        string $filename,
    ): self {
        return new self(
            sprintf(
                'Unknown environment variable "%s" in "%s".',
                $name,
                $filename
            )
        );
    }
}
