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
     * @throws EnvironmentKeysLoadException If the configuration path
     *     does not reference an existing regular file or the file
     *     does not return an EnvironmentKeys instance.
     */
    public function load(string $configurationFile): EnvironmentKeys
    {
        if (!is_file($configurationFile)) {
            throw EnvironmentKeysLoadException::invalidFilePath();
        }

        $keys = require $configurationFile;

        if (!$keys instanceof EnvironmentKeys) {
            throw EnvironmentKeysLoadException::invalidReturnType();
        }

        return $keys;
    }
}
