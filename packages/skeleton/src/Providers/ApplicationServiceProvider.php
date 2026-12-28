<?php

declare(strict_types=1);

namespace App\Providers;

use NomadRelay\Modules\ModuleRegistry;
use SensitiveParameter;

/**
 * Provides application-specific service definitions.
 *
 * Applications may register services, configuration objects
 * and dependency bindings using resolved environment values
 * and the current module registry.
 *
 * Services that can be automatically resolved through constructor
 * injection do not require explicit registration.
 */
final readonly class ApplicationServiceProvider
{
    /**
     * Register application-specific service definitions.
     *
     * The module registry should only be consulted to determine
     * which modules are enabled during application initialization.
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
    ): array {
        return [];
    }
}
