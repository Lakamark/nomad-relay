<?php

declare(strict_types=1);

namespace NomadRelay\Configuration;

use NomadRelay\Exception\Configuration\InvalidEnvironmentFileException;
use SensitiveParameter;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\Dotenv\Exception\FormatException;

/**
 * Loads environment variables for a NomadRelay application.
 *
 * Environment loading is independent from application
 * configuration validation and default values.
 *
 * Parsed environment variables are returned directly without
 * modifying the process environment.
 */
final readonly class EnvironmentLoader
{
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
     * independently of each other.
     *
     * System environment arguments are marked as sensitive to
     * prevent accidental disclosure through exception stack traces.
     *
     * Empty strings and numeric string values are preserved.
     * Application-specific validation is handled separately.
     *
     * @param string $projectDirectory Root application directory.
     * @param array<string, string>|null $systemEnvironment
     *     Optional system environment override.
     *
     * @return array<string, string>
     *
     * @throws InvalidEnvironmentFileException If an environment
     *     file cannot be read or contains invalid syntax.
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

        return array_replace(
            $environment,
            $localEnvironment,
            $systemEnvironment ?? []
        );
    }

    /**
     * Read and parse an optional environment file.
     *
     * Missing files are ignored to support applications
     * configured without local environment files.
     *
     * Invalid dotenv syntax is translated into a dedicated
     * NomadRelay exception without exposing parser diagnostics.
     *
     * @return array<string, string>
     *
     * @throws InvalidEnvironmentFileException If the file
     *     cannot be read or contains invalid syntax.
     */
    private function loadFile(
        #[SensitiveParameter]
        string $path
    ): array {
        if (!is_file($path)) {
            return [];
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw InvalidEnvironmentFileException::unreadableFile($path);
        }

        $dotenv = new Dotenv();

        try {
            $variables = $dotenv->parse($contents, $path);
        } catch (FormatException) {
            throw InvalidEnvironmentFileException::invalidSyntax($path);
        }

        $environment = [];

        foreach ($variables as $name => $value) {
            if (is_string($name) && is_string($value)) {
                $environment[$name] = $value;
            }
        }

        return $environment;
    }
}
