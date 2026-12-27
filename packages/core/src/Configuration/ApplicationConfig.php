<?php

declare(strict_types=1);

namespace NomadRelay\Configuration;

use DateTimeZone;
use NomadRelay\Exception\Configuration\InvalidConfigurationException;

/**
 * Provides immutable application configuration.
 *
 * Configuration is created from explicitly supplied environment
 * values to keep application settings independent of global state.
 */
final readonly class ApplicationConfig
{
    /**
     * Store the validated application settings.
     */
    private function __construct(
        public string $name,
        public Environment $environment,
        public bool $debug,
        public DateTimeZone $timezone,
        public string $locale,
    ) {
        self::validateDebugMode($environment, $debug);
    }

    /**
     * Create the application configuration from environment values.
     *
     * Missing variables use the default application settings.
     * Explicitly supplied values are normalized and validated.
     *
     * @param array<string, string> $environment
     *
     * @throws InvalidConfigurationException If a configuration value is invalid.
     */
    public static function fromEnvironment(array $environment): self
    {
        return new self(
            name: self::parseName($environment['APP_NAME'] ?? 'NomadRelay'),
            environment: self::parseEnvironment(
                $environment['APP_ENV'] ?? Environment::Production->value
            ),
            debug: self::parseBoolean(
                'APP_DEBUG',
                $environment['APP_DEBUG'] ?? 'false'
            ),
            timezone: self::parseTimezone(
                $environment['APP_TIMEZONE'] ?? 'America/Toronto'
            ),
            locale: self::parseLocale($environment['APP_LOCALE'] ?? 'en'),
        );
    }

    /**
     * Remove surrounding whitespace while preserving internal spaces.
     *
     * @throws InvalidConfigurationException If the application name is blank.
     */
    private static function parseName(string $value): string
    {
        $name = trim($value);

        if ($name === '') {
            throw InvalidConfigurationException::emptyApplicationName();
        }

        return $name;
    }

    /**
     * Normalize and resolve the application environment.
     *
     * Environment names are case-insensitive and surrounding
     * whitespace is removed before validation.
     *
     * @throws InvalidConfigurationException If the environment is unsupported.
     */
    private static function parseEnvironment(string $value): Environment
    {
        $normalized = strtolower(trim($value));

        return Environment::tryFrom($normalized)
            ?? throw InvalidConfigurationException::invalidEnvironment();
    }

    /**
     * Convert a configuration value into a strict boolean.
     *
     * Supported values are case-insensitive and surrounding
     * whitespace is removed before validation.
     *
     * @param string $variable Name of the configuration variable.
     * @param string $value Raw configuration value.
     *
     * @throws InvalidConfigurationException If the value is unsupported.
     */
    private static function parseBoolean(
        string $variable,
        string $value,
    ): bool {
        return match (strtolower(trim($value))) {
            'true', '1', 'yes', 'on' => true,
            'false', '0', 'no', 'off' => false,
            default => throw InvalidConfigurationException::invalidBoolean($variable),
        };
    }

    /**
     * Prevent debug mode from being enabled in production.
     *
     * @throws InvalidConfigurationException If production debug mode is enabled.
     */
    private static function validateDebugMode(
        Environment $environment,
        bool $debug,
    ): void {
        if ($environment === Environment::Production && $debug) {
            throw InvalidConfigurationException::debugEnabledInProduction();
        }
    }

    /**
     * Normalize and validate the application timezone identifier.
     *
     * Only standard timezone identifiers supported by PHP are accepted.
     * Fixed UTC offsets and timezone abbreviations are rejected.
     *
     * @throws InvalidConfigurationException If the timezone is unsupported.
     */
    private static function parseTimezone(string $value): DateTimeZone
    {
        $timezone = trim($value);

        if (!in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
            throw InvalidConfigurationException::invalidTimezone();
        }

        return new DateTimeZone($timezone);
    }

    /**
     * Normalize an application locale into a lowercase language
     * code and an optional uppercase region code.
     *
     * Both hyphen and underscore separators are accepted.
     * The normalized representation always uses an underscore.
     *
     * This method validates the identifier format without checking
     * whether the language or region exists.
     *
     * @throws InvalidConfigurationException If the locale format is invalid.
     */
    private static function parseLocale(string $value): string
    {
        $pattern = '/\A([a-zA-Z]{2})(?:[-_]([a-zA-Z]{2}))?\z/';

        if (preg_match($pattern, trim($value), $matches) !== 1) {
            throw InvalidConfigurationException::invalidLocale();
        }

        $language = strtolower($matches[1]);

        return isset($matches[2])
            ? $language . '_' . strtoupper($matches[2])
            : $language;
    }
}
