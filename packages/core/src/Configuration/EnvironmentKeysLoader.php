<?php

declare(strict_types=1);

namespace NomadRelay\Configuration;

use NomadRelay\Exception\Configuration\EnvironmentKeysLoadException;

/**
 * Loads application-specific environment key declarations
 * from a trusted PHP configuration file.
 *
 * The application is responsible for providing the configuration
 * file path and controlling its contents.
 *
 * Environment key validation is delegated to EnvironmentKeys.
 * Environment variable resolution is handled separately by
 * EnvironmentLoader.
 */
final readonly class EnvironmentKeysLoader
{
    /**
     * Load environment key declarations from a PHP configuration file.
     *
     * @param string $configurationFile Path to a trusted PHP configuration file.
     *
     * @return EnvironmentKeys The declared environment keys.
     *
     * @throws EnvironmentKeysLoadException If the configuration file
     *     is missing, fails the readability check or returns
     *     an incompatible value.
     */
    public function load(string $configurationFile): EnvironmentKeys
    {
        if (!is_file($configurationFile)) {
            throw EnvironmentKeysLoadException::invalidFilePath();
        }

        $this->assertReadableFile($configurationFile);

        $resolvedPath = realpath($configurationFile);

        if ($resolvedPath === false) {
            throw EnvironmentKeysLoadException::invalidFilePath();
        }

        // Prevent PHP include_path from redirecting configuration loading.
        $keys = self::executeConfigurationFile($resolvedPath);

        if (!$keys instanceof EnvironmentKeys) {
            throw EnvironmentKeysLoadException::invalidReturnType();
        }

        return $keys;
    }

    /**
     * Verify that the configuration file can be opened for reading.
     *
     * The temporary error handler is restricted to the opening
     * attempt and restored before configuration execution.
     *
     * @param string $configurationFile Path to the configuration file.
     *
     * @throws EnvironmentKeysLoadException If the file cannot be opened.
     */
    private function assertReadableFile(string $configurationFile): void
    {
        set_error_handler(
            static fn (): bool => true,
            E_WARNING
        );

        try {
            $stream = fopen($configurationFile, 'rb');
        } finally {
            restore_error_handler();
        }

        if ($stream === false) {
            throw EnvironmentKeysLoadException::unreadableFile();
        }

        fclose($stream);
    }

    /**
     * Execute the configuration file in an isolated variable scope.
     *
     * The configuration path is intentionally retrieved through
     * func_get_arg() to avoid exposing named parameters or the
     * loader instance to the included PHP file.
     *
     * @return mixed The value returned by the configuration file.
     */
    private static function executeConfigurationFile(): mixed
    {
        return require func_get_arg(0);
    }
}
