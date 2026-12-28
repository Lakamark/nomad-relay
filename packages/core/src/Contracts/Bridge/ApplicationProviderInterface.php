<?php

declare(strict_types=1);

namespace NomadRelay\Contracts\Bridge;

use NomadRelay\Modules\ModuleRegistryView;
use SensitiveParameter;

/**
 * Defines the contract for application-specific service registration.
 *
 * Application providers supply additional service definitions
 * after environment resolution and module registration, before
 * the dependency injection container is constructed.
 *
 * Providers remain optional and independent of the application's
 * directory structure and entry points.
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
     * Implementations are responsible for validating custom
     * configuration values and applying application-specific
     * defaults when optional environment values are unavailable.
     *
     * Implementations must preserve the SensitiveParameter
     * attribute on the environment parameter and avoid exposing
     * sensitive values in exception messages or logs.
     *
     * The ApplicationConfig service is reserved by the bridge
     * and must not be overridden by application providers.
     *
     * Return an empty array when no additional service
     * definitions are required.
     *
     * @param array<string, string> $environment Resolved environment values.
     * @param ModuleRegistryView $modules Read-only module registry view.
     *
     * @return array<string, mixed> Service definitions indexed
     *     by their container identifiers.
     */
    public function register(
        #[SensitiveParameter]
        array $environment,
        ModuleRegistryView $modules,
    ): array;
}
