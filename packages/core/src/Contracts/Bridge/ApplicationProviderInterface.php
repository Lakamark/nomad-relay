<?php

declare(strict_types=1);

namespace NomadRelay\Contracts\Bridge;

use NomadRelay\Modules\ModuleRegistryView;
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
     * Providers may inspect module definitions and activation
     * states through a read-only view of the module registry.
     *
     * Implementations should return an empty array when no
     * additional service definitions are required.
     *
     * @param array<string, string> $environment Resolved environment values.
     * @param ModuleRegistryView $modules Read-only application module registry view.
     *
     * @return array<string, mixed> Additional service definitions.
     */
    public function register(
        #[SensitiveParameter]
        array $environment,
        ModuleRegistryView $modules,
    ): array;
}
