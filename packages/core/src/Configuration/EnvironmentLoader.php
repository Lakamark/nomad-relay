<?php

declare(strict_types=1);

namespace NomadRelay\Configuration;

use NomadRelay\Exception\Configuration\InvalidConfigurationException;
use NomadRelay\Exception\Configuration\InvalidEnvironmentFileException;
use NomadRelay\Exception\Configuration\InvalidEnvironmentKeyException;
use SensitiveParameter;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\Dotenv\Exception\FormatException;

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
     * 1. Explicitly supplied system environment variables.
     * 2. Local environment file (.env.local).
     * 3. Default environment file (.env).
     *
     * Both environment files are optional and can be loaded
     * independently from each other.
     *
     * Required variables are validated after all environment
     * sources have been resolved.
     *
     * Filesystem paths and system environment arguments are
     * marked as sensitive to limit accidental disclosure.
     *
     * @param string $projectDirectory Root application directory.
     * @param array<string, string>|null $systemEnvironment
     *     Optional system environment override.
     *
     * @return array<string, string>
     *
     * @throws InvalidEnvironmentFileException If an environment
     *     file cannot be read or contains invalid syntax.
     * @throws InvalidConfigurationException If a required
     *     environment variable is missing or blank.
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

        $resolved = array_replace(
            $environment,
            $localEnvironment,
            $systemEnvironment ?? []
        );

        $this->validateRequiredVariables($resolved);

        return $resolved;
    }

    /**
     * Read, parse and validate an optional environment file.
     *
     * Missing files are ignored to support applications
     * configured without local environment files.
     *
     * Every parsed variable must be recognized by the Core
     * or explicitly registered by the application.
     *
     * Variable names are validated before environment sources
     * are merged to preserve the origin of configuration errors.
     *
     * @return array<string, string>
     *
     * @throws InvalidEnvironmentFileException If the file
     *     cannot be read or contains invalid syntax.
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

        $dotenv = new Dotenv();

        try {
            $variables = $dotenv->parse($contents, $path);
        } catch (FormatException) {
            throw InvalidEnvironmentFileException::invalidSyntax($path);
        }

        $environment = [];

        foreach ($variables as $name => $value) {
            if (!is_string($name) || !is_string($value)) {
                throw InvalidEnvironmentFileException::invalidSyntax($path);
            }

            if (!$this->keys->isAllowed($name)) {
                throw InvalidEnvironmentKeyException::unknownVariable(
                    $name,
                    basename($path)
                );
            }

            $environment[$name] = $value;
        }

        return $environment;
    }

    /**
     * Read an environment file without propagating filesystem
     * warnings that may expose sensitive filesystem paths.
     *
     * The previous PHP error handler is always restored after
     * the read operation, including when an exception occurs.
     *
     * @throws InvalidEnvironmentFileException If the file cannot
     *     be read without filesystem warnings.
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
            $contents = file_get_contents($path);
        } finally {
            restore_error_handler();
        }

        if ($contents === false || $warningRaised) {
            throw InvalidEnvironmentFileException::unreadableFile($path);
        }

        return $contents;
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
     * @param array<string, string> $environment Resolved variables.
     *
     * @throws InvalidConfigurationException If a required
     *     environment variable is missing or blank.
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

            if (trim($environment[$name]) === '') {
                throw InvalidConfigurationException::blankRequiredEnvironmentVariable(
                    $name
                );
            }
        }
    }
}
