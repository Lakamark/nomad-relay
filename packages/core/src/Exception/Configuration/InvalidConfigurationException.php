<?php

declare(strict_types=1);

namespace NomadRelay\Exception\Configuration;

use InvalidArgumentException;
use NomadRelay\Configuration\Environment;

/**
 * Thrown when an application configuration value is invalid.
 *
 * Factory methods provide consistent and actionable error messages
 * without exposing potentially sensitive environment values.
 */
final class InvalidConfigurationException extends InvalidArgumentException
{
    /**
     * Report an application name containing only whitespace
     * or an empty string.
     */
    public static function emptyApplicationName(): self
    {
        return new self(
            'APP_NAME must contain at least one non-whitespace character. '
            . 'Provide a valid application name or omit APP_NAME '
            . 'to use the default value.'
        );
    }

    /**
     * Report an unsupported application environment.
     *
     * The list of supported environments is generated dynamically
     * from the Environment enumeration.
     */
    public static function invalidEnvironment(): self
    {
        $environments = array_column(Environment::cases(), 'value');

        return new self(sprintf(
            'APP_ENV must be one of the following environments: %s.',
            implode(', ', $environments)
        ));
    }

    /**
     * Report an invalid boolean configuration value.
     *
     * @param string $variable Name of the configuration variable.
     */
    public static function invalidBoolean(string $variable): self
    {
        return new self(
            sprintf(
                '%s must be a valid boolean. '
                . 'Use true, false, 1, 0, yes, no, on or off.',
                $variable
            )
        );
    }

    /**
     * Report an attempt to enable debug mode in production.
     */
    public static function debugEnabledInProduction(): self
    {
        return new self(
            'APP_DEBUG cannot be enabled when APP_ENV is production. '
            . 'Set APP_DEBUG=false to disable debug mode.'
        );
    }

    /**
     * Report an unsupported application timezone identifier.
     */
    public static function invalidTimezone(): self
    {
        return new self(
            'APP_TIMEZONE must be a supported timezone identifier. '
            . 'Use a timezone such as America/Toronto, Europe/Paris or UTC.'
        );
    }

    /**
     * Report an unsupported application locale format.
     */
    public static function invalidLocale(): self
    {
        return new self(
            'APP_LOCALE must contain a two-letter language code '
            . 'optionally followed by a two-letter region code. '
            . 'Use a locale such as en, fr, fr_CA or en-US.'
        );
    }

    /**
     * Create an exception for a required environment variable
     * missing from all resolved configuration sources.
     *
     * @param string $name Validated environment variable name.
     */
    public static function missingRequiredEnvironmentVariable(
        string $name,
    ): self {
        return new self(
            sprintf(
                'Required environment variable "%s" is missing.',
                $name
            )
        );
    }

    /**
     * Create an exception for a required environment variable
     * containing an empty or whitespace-only value.
     *
     * The original variable value is intentionally excluded
     * from the exception message.
     *
     * @param string $name Validated environment variable name.
     */
    public static function blankRequiredEnvironmentVariable(
        string $name,
    ): self {
        return new self(
            sprintf(
                'Required environment variable "%s" must not be blank.',
                $name
            )
        );
    }

    /**
     * Identify a required setting without exposing the expression or its value.
     */
    public static function unresolvedRequiredReference(string $name): self
    {
        return new self(sprintf('Required environment variable "%s" contains an unresolved reference.', $name));
    }
}
