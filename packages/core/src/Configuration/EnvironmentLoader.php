<?php

declare(strict_types=1);

namespace NomadRelay\Configuration;

use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use NomadRelay\Exception\Configuration\InvalidEnvironmentFileException;
use NomadRelay\Exception\Configuration\InvalidEnvironmentKeyException;
use SensitiveParameter;

/**
 * Loads environment variables for a NomadRelay application.
 *
 * Environment sources are resolved according to their priority
 * before required application variables are validated.
 *
 * Application-specific value normalization and business rules
 * remain independent from environment loading.
 *
 * Parsed environment variables are returned directly without
 * modifying the process environment.
 */
final readonly class EnvironmentLoader
{
    /** Maximum raw size of each environment file before parsing (128 KiB). */
    private const int MAX_FILE_BYTES = 131072;

    /**
     * Create an environment loader with an optional collection
     * of application-specific environment registrations.
     *
     * The default collection contains only built-in variables
     * and does not require additional configuration.
     */
    public function __construct(
        private EnvironmentKeys $keys = new EnvironmentKeys(),
    ) {
    }

    /**
     * Load and merge environment variables for an application.
     *
     * Environment sources are resolved in the following priority
     * order, from highest to lowest:
     *
     * 1. System environment variables.
     * 2. Local environment file (.env.local).
     * 3. Default environment file (.env).
     *
     * When no explicit system environment is supplied, registered
     * variables are discovered from the current PHP process.
     *
     * An explicitly supplied array replaces process environment
     * discovery entirely. An empty array disables discovery.
     *
     * Environment files must contain only registered variables.
     * Unregistered system variables are silently ignored.
     *
     * Required variables are validated after all environment
     * sources have been resolved.
     *
     * @param string $projectDirectory Root application directory.
     * @param array<string, string>|null $systemEnvironment
     *     Optional system environment override.
     *
     * @return array<string, string>
     *
     * @throws InvalidEnvironmentFileException If an environment
     *     file cannot be read, exceeds 128 KiB or contains invalid syntax.
     * @throws InvalidEnvironmentKeyException If an environment
     *     file contains an unregistered variable.
     * @throws InvalidConfigurationException If a required
     *     environment variable is missing, blank or incomplete.
     */
    public function load(
        #[SensitiveParameter]
        string $projectDirectory,
        #[SensitiveParameter]
        ?array $systemEnvironment = null,
    ): array {
        $environment = $this->loadFile(
            $projectDirectory . DIRECTORY_SEPARATOR . '.env'
        );

        $localEnvironment = $this->loadFile(
            $projectDirectory . DIRECTORY_SEPARATOR . '.env.local'
        );

        $systemVariables = $systemEnvironment === null
            ? $this->loadSystemVariables()
            : $this->filterSystemVariables($systemEnvironment);

        $resolved = array_replace(
            $environment,
            $localEnvironment,
            array_map(
                static fn (string $value): array => ['value' => $value, 'incomplete' => false],
                $systemVariables
            )
        );

        $this->validateRequiredVariables($resolved);

        return array_map(static fn (array $entry): string => $entry['value'], $resolved);
    }

    /**
     * Read, parse and validate an optional environment file.
     *
     * Missing files are ignored to support applications
     * configured without local environment files.
     *
     * Interpolation reads earlier assignments in the same file only.
     *
     * Every parsed variable must be recognized by the Core
     * or explicitly registered by the application.
     *
     * Variable names are validated before environment sources
     * are merged to preserve the origin of configuration errors.
     *
     * Parser exceptions are converted into application-specific
     * exceptions without exposing sensitive file contents.
     *
     * @return array<string, array{value: string, incomplete: bool}>
     *
     * @throws InvalidEnvironmentFileException If the file
     *     cannot be read, exceeds 128 KiB or contains invalid syntax.
     * @throws InvalidEnvironmentKeyException If the file contains
     *     an unregistered environment variable.
     */
    private function loadFile(
        #[SensitiveParameter]
        string $path,
    ): array {
        if (!is_file($path)) {
            return [];
        }

        $contents = $this->readFile($path);

        return (new EnvironmentFileParser($this->keys))->parse($contents, $path);
    }

    /**
     * Read an environment file without propagating filesystem
     * warnings that may expose sensitive filesystem paths.
     *
     * The previous PHP error handler is always restored after
     * the read operation, including when an exception occurs.
     *
     * @throws InvalidEnvironmentFileException If the file cannot
     *     be read without filesystem warnings or exceeds 128 KiB.
     */
    private function readFile(
        #[SensitiveParameter]
        string $path,
    ): string {
        $warningRaised = false;

        set_error_handler(
            static function () use (&$warningRaised): bool {
                $warningRaised = true;

                return true;
            },
            E_WARNING
        );

        try {
            // One extra byte distinguishes an exact fit from a truncated file.
            $contents = file_get_contents($path, length: self::MAX_FILE_BYTES + 1);
        } finally {
            restore_error_handler();
        }

        if ($contents === false || $warningRaised) {
            throw InvalidEnvironmentFileException::unreadableFile($path);
        }

        if (strlen($contents) > self::MAX_FILE_BYTES) {
            throw InvalidEnvironmentFileException::tooLarge($path, self::MAX_FILE_BYTES);
        }

        return $contents;
    }

    /**
     * Load registered environment variables directly from
     * the current PHP process.
     *
     * Only explicitly recognized variable names are requested.
     * Unrelated process environment variables are never enumerated.
     *
     * Missing variables are omitted to preserve values previously
     * resolved from environment files.
     *
     * Existing values are preserved without normalization,
     * including empty strings and numeric string values.
     *
     * @return array<string, string>
     */
    private function loadSystemVariables(): array
    {
        $environment = [];

        foreach ($this->keys->all() as $name) {
            $value = getenv($name, true);

            if ($value === false) {
                continue;
            }

            $environment[$name] = $value;
        }

        return $environment;
    }

    /**
     * Retain only system environment variables recognized by
     * the Core or explicitly registered by the application.
     *
     * Unregistered operating system and server variables are
     * silently ignored.
     *
     * Original values and registration order are preserved
     * without normalization or type conversion.
     *
     * The supplied environment array is never modified.
     *
     * @param array<string, string> $environment System variables.
     *
     * @return array<string, string>
     */
    private function filterSystemVariables(
        #[SensitiveParameter]
        array $environment,
    ): array {
        $filtered = [];

        foreach ($environment as $name => $value) {
            if (!$this->keys->isAllowed($name)) {
                continue;
            }

            $filtered[$name] = $value;
        }

        return $filtered;
    }

    /**
     * Validate required environment variables after resolving
     * all supported configuration sources.
     *
     * Required variables must exist and contain at least one
     * non-whitespace character.
     *
     * Numeric zero and boolean-like strings remain valid.
     * Original values are preserved without normalization.
     *
     * Validation stops at the first invalid required variable
     * according to registration order.
     *
     * @param array<string, array{value: string, incomplete: bool}> $environment
     *
     * @throws InvalidConfigurationException If a required
     *     environment variable is missing, blank or incomplete.
     */
    private function validateRequiredVariables(
        #[SensitiveParameter]
        array $environment,
    ): void {
        foreach ($this->keys->required() as $name) {
            if (!array_key_exists($name, $environment)) {
                throw InvalidConfigurationException::missingRequiredEnvironmentVariable(
                    $name
                );
            }

            if (trim($environment[$name]['value']) === '') {
                throw InvalidConfigurationException::blankRequiredEnvironmentVariable(
                    $name
                );
            }

            if ($environment[$name]['incomplete']) {
                throw InvalidConfigurationException::unresolvedRequiredReference($name);
            }
        }
    }
}
