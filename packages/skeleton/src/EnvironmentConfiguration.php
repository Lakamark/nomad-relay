<?php

declare(strict_types=1);

namespace App;

use NomadRelay\Configuration\EnvironmentKeys;

/**
 * Loads application-specific environment key declarations
 * from a PHP configuration file.
 *
 * Environment key validation and environment variable
 * resolution are handled by NomadRelay Core.
 */
final readonly class EnvironmentConfiguration
{
    /**
     * Loads the environment key declarations from the given file.
     *
     * @param string $configurationFile Path to the PHP configuration file.
     *
     * @return EnvironmentKeys The declared environment keys.
     */
    public function load(string $configurationFile): EnvironmentKeys
    {
        return require $configurationFile;
    }
}
