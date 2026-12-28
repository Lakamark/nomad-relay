<?php

declare(strict_types=1);

namespace NomadRelay\Contracts\Bridge;

use NomadRelay\Modules\ModuleRegistry;
use SensitiveParameter;

/**
 * Defines the contract for application-specific service registration.
 *
 * Application providers supply additional service definitions
 * during application initialization, before the dependency
 * injection container is built.
 */
interface ApplicationProviderInterface
{
    /**
     * Returns application-specific service definitions using
     * resolved environment values and registered modules.
     *
     * Providers may inspect the module registry to determine
     * which services are required by enabled modules.
     *
     * Implementations should return an empty array when no
     * additional service definitions are required.
     *
     * @param array<string, string> $environment Resolved environment values.
     * @param ModuleRegistry $modules Registered application modules.
     *
     * @return array<string, mixed> Additional service definitions.
     */
    public function register(
        #[SensitiveParameter]
        array $environment,
        ModuleRegistry $modules,
    ): array;
}
